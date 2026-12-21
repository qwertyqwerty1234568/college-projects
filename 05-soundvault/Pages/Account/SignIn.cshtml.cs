using System.ComponentModel.DataAnnotations;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.Account;

public class SignInModel(IVaultDatabase db, AccountAccessService access) : PageModel
{
    [BindProperty] public SignInInput Input { get; set; } = new();

    public void OnGet(string? returnUrl = null) => Input.ReturnUrl = returnUrl;

    public async Task<IActionResult> OnPostAsync()
    {
        if (!ModelState.IsValid) return Page();

        var acc = db.FindAccountByEmail(Input.Email);
        if (acc == null || !CredentialHasher.Matches(Input.Password, acc.PasswordDigest))
        {
            ModelState.AddModelError("", "Неверный Email или пароль.");
            return Page();
        }

        await access.SignInWithGuestBagMigrationAsync(HttpContext, acc, Input.StaySignedIn);

        if (!string.IsNullOrEmpty(Input.ReturnUrl) && Url.IsLocalUrl(Input.ReturnUrl))
        {
            return Redirect(Input.ReturnUrl);
        }
        return RedirectToPage("/Index");
    }

    public class SignInInput
    {
        [Required(ErrorMessage = "Введите Email")]
        [EmailAddress(ErrorMessage = "Некорректный формат Email")]
        public string Email { get; set; } = string.Empty;

        [Required(ErrorMessage = "Введите пароль")]
        [DataType(DataType.Password)]
        public string Password { get; set; } = string.Empty;

        public bool StaySignedIn { get; set; } = true;
        public string? ReturnUrl { get; set; }
    }
}
