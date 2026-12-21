using System.ComponentModel.DataAnnotations;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;

namespace SoundVault.Web.Pages.Account;

public class RecoverModel(AccountAccessService access) : PageModel
{
    [BindProperty] public RecoverInput Input { get; set; } = new();

    public void OnGet() { }

    public IActionResult OnPost()
    {
        if (!ModelState.IsValid) return Page();

        var (ok, err) = access.ResetMemberPassword(Input.Email, Input.NewPassword);
        if (!ok)
        {
            ModelState.AddModelError("", err ?? "Не удалось обновить пароль.");
            return Page();
        }

        TempData["VaultSuccess"] = "Пароль успешно изменён! Войдите с новым паролем.";
        return RedirectToPage("/Account/SignIn");
    }

    public class RecoverInput
    {
        [Required(ErrorMessage = "Укажите Email")]
        [EmailAddress(ErrorMessage = "Некорректный формат Email")]
        public string Email { get; set; } = string.Empty;

        [Required(ErrorMessage = "Укажите новый пароль")]
        [StringLength(50, MinimumLength = 6, ErrorMessage = "Минимум 6 символов")]
        [RegularExpression(@"^(?=.*[a-zA-Zа-яА-ЯёЁ])(?=.*\d).+$", ErrorMessage = "Нужна минимум 1 буква и 1 цифра")]
        [DataType(DataType.Password)]
        public string NewPassword { get; set; } = string.Empty;

        [Required(ErrorMessage = "Повторите пароль")]
        [Compare(nameof(NewPassword), ErrorMessage = "Пароли не совпадают")]
        [DataType(DataType.Password)]
        public string ConfirmPassword { get; set; } = string.Empty;
    }
}
