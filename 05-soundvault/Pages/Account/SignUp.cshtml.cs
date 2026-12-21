using System.ComponentModel.DataAnnotations;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;

namespace SoundVault.Web.Pages.Account;

public class SignUpModel(AccountAccessService access) : PageModel
{
    [BindProperty] public SignUpInput Input { get; set; } = new();

    public void OnGet() { }

    public async Task<IActionResult> OnPostAsync()
    {
        if (!ModelState.IsValid) return Page();

        var (ok, err, account) = access.RegisterMember(Input.Email, Input.Password, Input.DisplayName, Input.PhoneNumber);
        if (!ok || account == null)
        {
            ModelState.AddModelError("", err ?? "Ошибка регистрации.");
            return Page();
        }

        await access.SignInWithGuestBagMigrationAsync(HttpContext, account, true);
        TempData["VaultSuccess"] = "Добро пожаловать в SoundVault!";
        return RedirectToPage("/Index");
    }

    public class SignUpInput
    {
        [Required(ErrorMessage = "Укажите имя и фамилию")]
        [StringLength(100, MinimumLength = 2, ErrorMessage = "Имя должно содержать от 2 до 100 символов")]
        public string DisplayName { get; set; } = string.Empty;

        [Required(ErrorMessage = "Укажите Email")]
        [EmailAddress(ErrorMessage = "Некорректный формат Email")]
        public string Email { get; set; } = string.Empty;

        [Required(ErrorMessage = "Укажите телефон")]
        [RegularExpression(@"^(\+7|8)?[\s\-]?\(?[489][0-9]{2}\)?[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}$", ErrorMessage = "Введите номер РФ в формате +7 (999) 123-45-67")]
        public string PhoneNumber { get; set; } = string.Empty;

        [Required(ErrorMessage = "Придумайте пароль")]
        [StringLength(50, MinimumLength = 6, ErrorMessage = "Минимум 6 символов")]
        [RegularExpression(@"^(?=.*[a-zA-Zа-яА-ЯёЁ])(?=.*\d).+$", ErrorMessage = "Нужна минимум 1 буква и 1 цифра")]
        [DataType(DataType.Password)]
        public string Password { get; set; } = string.Empty;

        [Required(ErrorMessage = "Повторите пароль")]
        [Compare(nameof(Password), ErrorMessage = "Пароли не совпадают")]
        [DataType(DataType.Password)]
        public string ConfirmPassword { get; set; } = string.Empty;

        [Range(typeof(bool), "true", "true", ErrorMessage = "Необходимо согласие с правилами")]
        public bool AcceptRules { get; set; } = true;
    }
}
