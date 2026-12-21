using System.Text;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.StudioAdmin;

[Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
public class OrdersModel(IVaultDatabase db, IHubContext<LoungeHub> hub) : PageModel
{
    public List<VaultOrder> Orders { get; private set; } = [];
    public Dictionary<string, int> StageCounts { get; private set; } = new();
    public int TotalCount { get; private set; }

    [BindProperty(SupportsGet = true)] public string? Stage { get; set; }
    [BindProperty(SupportsGet = true)] public string? Search { get; set; }

    public void OnGet()
    {
        var all = db.ListAllOrders();
        TotalCount = all.Count;
        StageCounts = OrderStage.All.ToDictionary(s => s, s => all.Count(o => o.CurrentStage == s));
        Orders = Filter(all, Stage, Search).ToList();
    }

    public IActionResult OnGetExportCsv(string? stage, string? search)
    {
        var filtered = Filter(db.ListAllOrders(), stage, search).ToList();

        static string Esc(string? v) => $"\"{(v ?? string.Empty).Replace("\"", "\"\"")}\"";
        var sb = new StringBuilder();
        sb.AppendLine("Код;Дата;Получатель;Телефон;Доставка;Адрес;Оплата;Промокод;Скидка;Доставка_₽;Итого_₽;Этап;Позиции");

        foreach (var o in filtered)
        {
            var lines = string.Join(" | ", o.Lines.Select(l => $"{l.Title} x{l.Quantity}"));
            sb.AppendLine(string.Join(";",
                Esc(o.ReferenceCode),
                Esc(o.PlacedAt.ToLocalTime().ToString("dd.MM.yyyy HH:mm")),
                Esc(o.RecipientName),
                Esc(o.RecipientPhone),
                Esc(o.DeliveryOption),
                Esc(o.DestinationAddress),
                Esc(o.PaymentOption),
                Esc(o.AppliedVoucher ?? "—"),
                o.VoucherDiscount.ToString("0"),
                o.DeliveryFee.ToString("0"),
                o.GrandTotal.ToString("0"),
                Esc(o.CurrentStage),
                Esc(lines)));
        }

        var bytes = Encoding.UTF8.GetPreamble().Concat(Encoding.UTF8.GetBytes(sb.ToString())).ToArray();
        return File(bytes, "text/csv; charset=utf-8", $"soundvault-orders-{DateTime.Now:yyyyMMdd-HHmm}.csv");
    }

    public async Task<IActionResult> OnPostChangeStageAsync(string id, string nextStage, string? returnStage, string? returnSearch)
    {
        var order = db.FindOrderById(id);
        if (order == null || !OrderStage.All.Contains(nextStage))
        {
            TempData["VaultError"] = "Заказ или статус некорректны.";
            return RedirectToPage(new { stage = returnStage, search = returnSearch });
        }

        db.AdvanceOrderStage(id, nextStage);

        await hub.Clients.Groups($"owner_{order.OwnerKey}", "SoundVaultStaff").SendAsync("OrderProgressChanged", new
        {
            orderId = order.Id,
            referenceCode = order.ReferenceCode,
            stage = nextStage,
            ownerKey = order.OwnerKey
        });

        TempData["VaultSuccess"] = $"Этап заказа {order.ReferenceCode} изменён на «{nextStage}».";
        return RedirectToPage(new { stage = returnStage, search = returnSearch });
    }

    public async Task<IActionResult> OnPostEditOrderAsync(
        string id,
        string recipientName,
        string recipientPhone,
        string destinationAddress,
        string? buyerNote,
        string nextStage,
        string? returnStage,
        string? returnSearch)
    {
        if (string.IsNullOrWhiteSpace(recipientName) || string.IsNullOrWhiteSpace(recipientPhone) || string.IsNullOrWhiteSpace(destinationAddress))
        {
            TempData["VaultError"] = "Имя, телефон и адрес заказа не могут быть пустыми.";
            return RedirectToPage(new { stage = returnStage, search = returnSearch });
        }

        var outcome = db.UpdateOrderDetails(id, recipientName, recipientPhone, destinationAddress, buyerNote, nextStage);
        if (!outcome.Ok)
        {
            TempData["VaultError"] = outcome.ErrorText ?? "Не удалось изменить заказ.";
            return RedirectToPage(new { stage = returnStage, search = returnSearch });
        }

        var order = db.FindOrderById(id);
        if (order != null)
        {
            await hub.Clients.Groups($"owner_{order.OwnerKey}", "SoundVaultStaff").SendAsync("OrderProgressChanged", new
            {
                orderId = order.Id,
                referenceCode = order.ReferenceCode,
                stage = order.CurrentStage,
                ownerKey = order.OwnerKey
            });
            TempData["VaultSuccess"] = $"Заказ {order.ReferenceCode} обновлён.";
        }

        return RedirectToPage(new { stage = returnStage, search = returnSearch });
    }

    public IActionResult OnPostDelete(string id, string? returnStage, string? returnSearch)
    {
        if (db.RemoveOrder(id))
            TempData["VaultSuccess"] = "Заказ удалён.";
        else
            TempData["VaultError"] = "Не удалось удалить заказ.";

        return RedirectToPage(new { stage = returnStage, search = returnSearch });
    }

    private static IEnumerable<VaultOrder> Filter(IEnumerable<VaultOrder> src, string? stage, string? search)
    {
        if (!string.IsNullOrWhiteSpace(stage) && stage != "Все")
            src = src.Where(o => o.CurrentStage == stage);

        if (!string.IsNullOrWhiteSpace(search))
        {
            var q = search.Trim();
            src = src.Where(o =>
                o.ReferenceCode.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                o.RecipientName.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                o.RecipientPhone.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                o.DestinationAddress.Contains(q, StringComparison.OrdinalIgnoreCase));
        }
        return src;
    }
}
