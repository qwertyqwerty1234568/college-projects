using System.ComponentModel.DataAnnotations;
using System.Security.Claims;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Showcase;

public class ItemModel(CatalogService catalog, IVaultDatabase db) : PageModel
{
    public InstrumentDetailModel? Detail { get; private set; }

    [BindProperty]
    [Range(1, 5, ErrorMessage = "Выберите оценку от 1 до 5")]
    public int RatingStars { get; set; } = 5;

    [BindProperty]
    [Required(ErrorMessage = "Напишите текст отзыва")]
    [StringLength(2000, MinimumLength = 5, ErrorMessage = "Отзыв должен содержать от 5 до 2000 символов")]
    public string ReviewBody { get; set; } = string.Empty;

    public IActionResult OnGet(int id)
    {
        var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        Detail = catalog.GetDetails(id, ownerKey);
        if (Detail == null) return NotFound("Инструмент не найден");
        return Page();
    }

    public IActionResult OnPostAddReview(int id)
    {
        if (User.Identity?.IsAuthenticated != true)
        {
            TempData["VaultError"] = "Войдите в аккаунт, чтобы оставить отзыв.";
            return RedirectToPage("/Account/SignIn", new { returnUrl = $"/Showcase/Item/{id}" });
        }

        var item = db.FindInstrument(id);
        if (item == null) return NotFound();

        if (!ModelState.IsValid)
        {
            var ownerKey = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
            Detail = catalog.GetDetails(id, ownerKey);
            return Page();
        }

        db.InsertReview(new ListenerReview
        {
            InstrumentId = id,
            AccountId = User.FindFirstValue(ClaimTypes.NameIdentifier) ?? string.Empty,
            AuthorName = VisitorIdentityResolver.ResolveDisplayName(HttpContext),
            Stars = Math.Clamp(RatingStars, 1, 5),
            Body = ReviewBody.Trim(),
            PublishedAt = DateTime.UtcNow
        });

        TempData["VaultSuccess"] = "Спасибо! Ваш отзыв опубликован.";
        return RedirectToPage(new { id });
    }
}
