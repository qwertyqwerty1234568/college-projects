using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.StudioAdmin;

[Authorize(Roles = $"{VaultRoles.Director},{VaultRoles.Curator}")]
public class ReviewsModel(EngagementService engagement, IVaultDatabase db) : PageModel
{
    public List<ReviewModerationModel> Reviews { get; private set; } = [];
    public int TotalCount { get; private set; }
    public int UnansweredCount { get; private set; }
    public int AnsweredCount { get; private set; }
    public int LowRatingCount { get; private set; }

    [BindProperty(SupportsGet = true)] public string? Filter { get; set; } = "all";
    [BindProperty(SupportsGet = true)] public string? Search { get; set; }

    public void OnGet()
    {
        var all = engagement.GetModerationReviews("all");
        TotalCount = all.Count;
        UnansweredCount = all.Count(r => string.IsNullOrEmpty(r.StudioResponse));
        AnsweredCount = all.Count(r => !string.IsNullOrEmpty(r.StudioResponse));
        LowRatingCount = all.Count(r => r.Stars <= 3);

        var filtered = engagement.GetModerationReviews(Filter);
        if (!string.IsNullOrWhiteSpace(Search))
        {
            var q = Search.Trim();
            filtered = filtered.Where(r =>
                r.InstrumentTitle.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                r.AuthorName.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                r.Body.Contains(q, StringComparison.OrdinalIgnoreCase)).ToList();
        }
        Reviews = filtered;
    }

    public IActionResult OnPostReply(string reviewId, int instrumentId, string replyText, string? returnTo)
    {
        if (string.IsNullOrWhiteSpace(replyText))
        {
            TempData["VaultError"] = "Введите текст ответа.";
            return returnTo == "item"
                ? RedirectToPage("/Showcase/Item", new { id = instrumentId })
                : RedirectToPage();
        }

        db.AttachStudioResponse(reviewId, VisitorIdentityResolver.ResolveDisplayName(HttpContext), replyText.Trim());
        TempData["VaultSuccess"] = "Ответ студии опубликован.";

        return returnTo switch
        {
            "item" => RedirectToPage("/Showcase/Item", new { id = instrumentId }),
            "dashboard" => RedirectToPage("/StudioAdmin/Index"),
            _ => RedirectToPage()
        };
    }

    public IActionResult OnPostDelete(string reviewId, int? instrumentId, string? returnTo)
    {
        if (db.RemoveReview(reviewId))
            TempData["VaultSuccess"] = "Отзыв удалён.";
        else
            TempData["VaultError"] = "Отзыв не найден.";

        if (returnTo == "item" && instrumentId.HasValue)
            return RedirectToPage("/Showcase/Item", new { id = instrumentId.Value });
        return RedirectToPage();
    }
}
