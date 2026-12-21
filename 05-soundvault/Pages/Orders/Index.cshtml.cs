using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Orders;

public class IndexModel(IVaultDatabase db) : PageModel
{
    public List<VaultOrder> Orders { get; private set; } = [];

    public void OnGet()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey))
        {
            Orders = db.ListOwnerOrders(ownerKey);
        }
    }
}
