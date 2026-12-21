using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Application;
using SoundVault.Web.Application.Cqrs;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Orders;

public class TrackModel(
    IVaultDatabase db,
    BagCheckoutService bags,
    IHubContext<LoungeHub> hub,
    IQueryHandler<GetOrderDetailsQuery, OrderDetailsDto?> orderDetailsHandler) : PageModel
{
    public OrderDetailsDto? Order { get; private set; }

    public async Task<IActionResult> OnGetAsync(string id)
    {
        var raw = db.FindOrderById(id);
        if (raw == null) return NotFound("Заказ не найден");

        var actor = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        bool isStaff = VisitorIdentityResolver.IsStaff(User);
        Order = await orderDetailsHandler.HandleAsync(new GetOrderDetailsQuery(id, actor, isStaff));
        if (Order == null) return Forbid();
        return Page();
    }

    public async Task<IActionResult> OnPostCancelAsync(string id)
    {
        var actor = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        bool staff = VisitorIdentityResolver.IsStaff(User);
        var res = db.CancelOrder(id, actor, staff);

        if (!res.Ok)
        {
            TempData["VaultError"] = res.ErrorText ?? "Не удалось отменить заказ.";
        }
        else
        {
            var order = db.FindOrderById(id);
            if (order != null)
            {
                await hub.Clients.Group("SoundVaultStaff").SendAsync("OrderProgressChanged", new
                {
                    orderId = order.Id,
                    referenceCode = order.ReferenceCode,
                    stage = order.CurrentStage,
                    ownerKey = order.OwnerKey
                });
            }
            TempData["VaultSuccess"] = "Заказ отменён, инструменты возвращены на склад.";
        }

        return RedirectToPage(new { id });
    }

    public IActionResult OnPostRepeat(string id)
    {
        var order = db.FindOrderById(id);
        if (order == null) return NotFound();

        var actor = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        if (order.OwnerKey != actor && !VisitorIdentityResolver.IsStaff(User)) return Forbid();

        int added = 0;
        var skipped = new List<string>();
        foreach (var line in order.Lines)
        {
            var item = db.FindInstrument(line.InstrumentId);
            if (item != null && !item.IsSoldOut)
            {
                bags.Add(actor, item.Id, Math.Min(line.Quantity, item.StockUnits));
                added++;
            }
            else
            {
                skipped.Add(line.Title);
            }
        }

        if (added == 0)
        {
            TempData["VaultError"] = "Позиции из этого заказа сейчас отсутствуют на складе.";
            return RedirectToPage(new { id });
        }

        TempData["VaultSuccess"] = skipped.Count > 0
            ? $"В корзину добавлены доступные позиции ({added}). Нет в наличии: {string.Join(", ", skipped)}."
            : "Все позиции заказа добавлены в корзину!";
        return RedirectToPage("/Bag/Index");
    }
}
