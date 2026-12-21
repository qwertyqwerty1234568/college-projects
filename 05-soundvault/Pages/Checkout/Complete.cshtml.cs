using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Checkout;

public class CompleteModel(IVaultDatabase db) : PageModel
{
    public VaultOrder? Order { get; private set; }

    public IActionResult OnGet(string orderId)
    {
        Order = db.FindOrderById(orderId);
        if (Order == null) return RedirectToPage("/Index");

        var actor = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (Order.OwnerKey != actor && !VisitorIdentityResolver.IsStaff(User)) return Forbid();
        return Page();
    }
}
