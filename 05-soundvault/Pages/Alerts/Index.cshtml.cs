using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Alerts;

public class IndexModel(IVaultDatabase db) : PageModel
{
    public List<UserAlert> Alerts { get; private set; } = [];

    public void OnGet()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey))
        {
            Alerts = db.ListAlerts(ownerKey);
        }
    }

    public IActionResult OnPostMarkAll(List<string> ids)
    {
        if (ids is { Count: > 0 })
        {
            var ownerKey = VisitorIdentityResolver.ResolveOwnerKey(HttpContext);
            db.MarkAlertsSeenBatch(ownerKey, ids);
            TempData["VaultSuccess"] = $"Отмечено прочитанными: {ids.Count}";
        }
        return RedirectToPage();
    }
}
