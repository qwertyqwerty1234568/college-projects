using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;

namespace SoundVault.Web.Pages.Showcase;

public class BookmarksModel(EngagementService engagement) : PageModel
{
    public List<ShowcaseCardModel> Items { get; private set; } = [];

    public void OnGet()
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (!string.IsNullOrEmpty(ownerKey))
        {
            Items = engagement.GetBookmarks(ownerKey);
        }
    }
}
