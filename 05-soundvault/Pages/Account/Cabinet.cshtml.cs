using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Account;

[Authorize]
public class CabinetModel(IVaultDatabase db, EngagementService engagement, AccountAccessService access) : PageModel
{
    public VaultAccount Account { get; private set; } = null!;
    public PrivilegeStatusModel Privileges { get; private set; } = null!;
    public List<VaultOrder> Orders { get; private set; } = [];
    public List<ShowcaseCardModel> Bookmarks { get; private set; } = [];
    public List<ShowcaseCardModel> Watchlist { get; private set; } = [];
    public List<UserAlert> Alerts { get; private set; } = [];

    public IActionResult OnGet()
    {
        var id = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var acc = db.FindAccountById(id);
        if (acc == null) return RedirectToPage("/Account/SignIn");

        Account = acc;
        Privileges = access.GetPrivilegeStatus(id, acc.AccessRole);
        Orders = db.ListOwnerOrders(id);
        Bookmarks = engagement.GetBookmarks(id);
        Watchlist = engagement.GetRestockWatchlist(id);
        Alerts = db.ListAlerts(id);
        return Page();
    }

    public IActionResult OnPostUnwatch(int instrumentId)
    {
        var id = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
        db.UnsubscribeRestockAlert(id, instrumentId);
        TempData["VaultSuccess"] = "Позиция удалена из листа ожидания.";
        return RedirectToPage();
    }
}
