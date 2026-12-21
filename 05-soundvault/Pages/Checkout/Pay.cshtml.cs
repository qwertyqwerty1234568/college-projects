using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using Microsoft.AspNetCore.SignalR;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Hubs;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Checkout;

public class PayModel(IVaultDatabase db, IHubContext<LoungeHub> hub) : PageModel
{
    public VaultOrder? Order { get; private set; }

    public IActionResult OnGet(string orderId)
    {
        Order = db.FindOrderById(orderId);
        if (Order == null) return RedirectToPage("/Index");

        var actor = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (Order.OwnerKey != actor && !VisitorIdentityResolver.IsStaff(User)) return Forbid();

        if (Order.CurrentStage != OrderStage.Created)
        {
            return RedirectToPage("/Checkout/Complete", new { orderId = Order.Id });
        }

        return Page();
    }

    public async Task<IActionResult> OnPostConfirmAsync(string orderId)
    {
        var actor = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        bool staff = VisitorIdentityResolver.IsStaff(User);
        var res = db.MarkOrderPaid(orderId, actor, staff);
        if (!res.Ok)
        {
            TempData["VaultError"] = res.ErrorText ?? "Не удалось провести оплату.";
            return RedirectToPage("/Orders/Track", new { id = orderId });
        }

        var order = db.FindOrderById(orderId);
        if (order != null)
        {
            await hub.Clients.Group($"owner_{order.OwnerKey}").SendAsync("OrderProgressChanged", new
            {
                orderId = order.Id,
                referenceCode = order.ReferenceCode,
                stage = order.CurrentStage,
                ownerKey = order.OwnerKey
            });
        }

        TempData["VaultSuccess"] = $"Оплата заказа {order?.ReferenceCode} подтверждена!";
        return RedirectToPage("/Checkout/Complete", new { orderId });
    }
}
