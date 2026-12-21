using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.RazorPages;
using SoundVault.Web.Application;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Pages.StudioAdmin;

[Authorize(Roles = VaultRoles.Director)]
public class AccountsModel(AccountAccessService access, IVaultDatabase db) : PageModel
{
    public List<AccountSummaryModel> Accounts { get; private set; } = [];
    public Dictionary<string, int> OrderCounts { get; private set; } = new();
    public Dictionary<string, decimal> OrderTotals { get; private set; } = new();
    public string CurrentDirectorId { get; private set; } = "";

    [BindProperty(SupportsGet = true)] public string? Role { get; set; }
    [BindProperty(SupportsGet = true)] public string? Search { get; set; }

    public void OnGet()
    {
        CurrentDirectorId = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        var all = access.ListAccountSummaries();
        var orders = db.ListAllOrders();

        OrderCounts = orders.GroupBy(o => o.OwnerKey).ToDictionary(g => g.Key, g => g.Count());
        OrderTotals = orders.Where(o => o.CurrentStage != OrderStage.Cancelled)
            .GroupBy(o => o.OwnerKey).ToDictionary(g => g.Key, g => g.Sum(o => o.GrandTotal));

        var filtered = all.AsEnumerable();
        if (!string.IsNullOrWhiteSpace(Role) && Role != "Все")
            filtered = filtered.Where(a => a.AccessRole == Role);

        if (!string.IsNullOrWhiteSpace(Search))
        {
            var q = Search.Trim();
            filtered = filtered.Where(a =>
                a.DisplayName.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                a.Email.Contains(q, StringComparison.OrdinalIgnoreCase) ||
                a.PhoneNumber.Contains(q, StringComparison.OrdinalIgnoreCase));
        }

        Accounts = filtered.ToList();
    }

    public IActionResult OnPostChangeRole(string accountId, string role)
    {
        if (!VaultRoles.All.Contains(role))
        {
            TempData["VaultError"] = "Некорректная роль.";
            return RedirectToPage();
        }

        var me = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (accountId == me && role != VaultRoles.Director)
        {
            TempData["VaultError"] = "Нельзя понизить роль самого себя.";
            return RedirectToPage();
        }

        var target = db.FindAccountById(accountId);
        // страховка чтобы случайно не остаться вообще без единого админа в системе
        if (target?.AccessRole == VaultRoles.Director && role != VaultRoles.Director &&
            db.ListAccounts().Count(a => a.AccessRole == VaultRoles.Director) <= 1)
        {
            TempData["VaultError"] = "В системе должен оставаться хотя бы один Админ.";
            return RedirectToPage();
        }

        db.ChangeAccountRole(accountId, role);
        TempData["VaultSuccess"] = "Роль аккаунта обновлена.";
        return RedirectToPage();
    }

    public IActionResult OnPostDelete(string accountId)
    {
        var me = VisitorIdentityResolver.ReadOwnerKeyReadOnly(HttpContext);
        if (accountId == me)
        {
            TempData["VaultError"] = "Нельзя удалить собственный аккаунт.";
            return RedirectToPage();
        }

        var target = db.FindAccountById(accountId);
        if (target?.AccessRole == VaultRoles.Director &&
            db.ListAccounts().Count(a => a.AccessRole == VaultRoles.Director) <= 1)
        {
            TempData["VaultError"] = "Нельзя удалить единственного Управляющего.";
            return RedirectToPage();
        }

        if (db.RemoveAccount(accountId))
            TempData["VaultSuccess"] = $"Аккаунт {target?.DisplayName} удалён.";
        else
            TempData["VaultError"] = "Аккаунт не найден.";

        return RedirectToPage();
    }
}
