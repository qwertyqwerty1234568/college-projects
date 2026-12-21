using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Lounge;

public class IndexModel(IVaultDatabase db) : PageModel
{
    public List<SupportDialogEntry> VisibleMessages { get; private set; } = [];
    public List<VaultOrder> SelectableOrders { get; private set; } = [];
    public bool IsStaff { get; private set; }
    public string? InitialOrder { get; private set; }
    public string CurrentUserName { get; private set; } = "Гость";
    public string CurrentUserRole { get; private set; } = VaultRoles.Member;

    public void OnGet(string? order = null)
    {
        IsStaff = VisitorIdentityResolver.IsStaff(User);
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        CurrentUserName = VisitorIdentityResolver.ResolveDisplayName(HttpContext);
        CurrentUserRole = VisitorIdentityResolver.ResolveRole(HttpContext);
        InitialOrder = order;

        SelectableOrders = IsStaff
            ? db.ListAllOrders()
            : (string.IsNullOrEmpty(ownerKey) ? [] : db.ListOwnerOrders(ownerKey));

        var all = db.ListDialogEntries();
        VisibleMessages = IsStaff
            ? all
            : all.Where(m =>
            {
                if (!m.IsOrderTicket) return true;
                if (!string.IsNullOrEmpty(ownerKey) && m.AuthorKey == ownerKey) return true;
                return !string.IsNullOrEmpty(m.OrderReference) &&
                       SelectableOrders.Any(o => o.ReferenceCode.Equals(m.OrderReference, StringComparison.OrdinalIgnoreCase));
            }).ToList();
    }
}
