using Microsoft.AspNetCore.Authentication;
using Microsoft.AspNetCore.Authentication.Cookies;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;

namespace SoundVault.Web.Pages.Account;

public class SignOutModel : PageModel
{
    public async Task<IActionResult> OnGetAsync() => await PerformSignOut();
    public async Task<IActionResult> OnPostAsync() => await PerformSignOut();

    private async Task<IActionResult> PerformSignOut()
    {
        await HttpContext.SignOutAsync(CookieAuthenticationDefaults.AuthenticationScheme);
        TempData["VaultSuccess"] = "Вы вышли из аккаунта.";
        return RedirectToPage("/Index");
    }
}
