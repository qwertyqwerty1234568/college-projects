using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Showcase;

public class VersusModel(EngagementService engagement, IVaultDatabase db) : PageModel
{
    public List<VersusGroupModel> Groups { get; private set; } = [];
    public VersusGroupModel? ActiveGroup { get; private set; }

    [BindProperty(SupportsGet = true)] public string? Group { get; set; }

    public void OnGet()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey))
        {
            var state = engagement.GetVersusState(ownerKey, Group);
            Groups = state.Groups;
            ActiveGroup = state.ActiveGroup != null
                ? Groups.FirstOrDefault(g => g.GearType.Equals(state.ActiveGroup, StringComparison.OrdinalIgnoreCase))
                : null;
        }
    }

    public IActionResult OnPostClearGroup(string gearType)
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey) && !string.IsNullOrWhiteSpace(gearType))
        {
            db.ClearVersusGroup(ownerKey, gearType);
        }
        return RedirectToPage();
    }

    public IActionResult OnPostClearAll()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey))
        {
            db.ClearVersus(ownerKey);
        }
        return RedirectToPage();
    }
}
