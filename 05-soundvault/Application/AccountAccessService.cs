using System.Security.Claims;
using Microsoft.AspNetCore.Authentication;
using Microsoft.AspNetCore.Authentication.Cookies;
using SoundVault.Web.Domain;
using SoundVault.Web.Infrastructure;

namespace SoundVault.Web.Application;

public class AccountAccessService(IVaultDatabase db)
{
    public (bool Ok, string? Error, VaultAccount? Account) RegisterMember(
        string email,
        string password,
        string displayName,
        string phoneNumber)
    {
        var cleanEmail = email.Trim().ToLowerInvariant();
        if (db.FindAccountByEmail(cleanEmail) != null)
        {
            return (false, "Пользователь с таким Email уже зарегистрирован.", null);
        }

        var account = new VaultAccount
        {
            Email = cleanEmail,
            PasswordDigest = CredentialHasher.ComputeDigest(password),
            DisplayName = displayName.Trim(),
            PhoneNumber = phoneNumber.Trim(),
            AccessRole = VaultRoles.Member,
            RegisteredAt = DateTime.UtcNow
        };

        db.InsertAccount(account);
        return (true, null, account);
    }

    public (bool Ok, string? Error) ResetMemberPassword(string email, string newPassword)
    {
        var account = db.FindAccountByEmail(email);
        if (account == null)
        {
            return (false, "Аккаунт с указанным Email не найден.");
        }

        // сотрудникам через форму восстановления пароль не сбрасываем, только через админа
        if (account.AccessRole == VaultRoles.Director || account.AccessRole == VaultRoles.Curator)
        {
            return (false, "Сброс паролей сотрудников студии отключён. Обратитесь к админу.");
        }

        db.ChangeAccountPassword(account.AccountId, CredentialHasher.ComputeDigest(newPassword));
        return (true, null);
    }

    public async Task SignInWithGuestBagMigrationAsync(HttpContext ctx, VaultAccount account, bool persistent)
    {
        // если гость уже успел накидать что-то в корзину до входа, переливаем в его аккаунт
        if (ctx.Request.Cookies.TryGetValue(VisitorIdentityResolver.VisitorCookieName, out var guestKey) &&
            !string.IsNullOrWhiteSpace(guestKey))
        {
            var guestBag = db.GetBag(guestKey);
            if (guestBag.Lines.Count > 0)
            {
                foreach (var line in guestBag.Lines)
                {
                    db.PutIntoBag(account.AccountId, line.InstrumentId, line.Quantity);
                }
                db.EmptyBag(guestKey);
            }
        }

        var claims = new List<Claim>
        {
            new(ClaimTypes.NameIdentifier, account.AccountId),
            new(ClaimTypes.Name, account.DisplayName),
            new(ClaimTypes.Email, account.Email),
            new(ClaimTypes.Role, account.AccessRole),
            new("Phone", account.PhoneNumber)
        };

        var identity = new ClaimsIdentity(claims, CookieAuthenticationDefaults.AuthenticationScheme);
        var principal = new ClaimsPrincipal(identity);

        await ctx.SignInAsync(
            CookieAuthenticationDefaults.AuthenticationScheme,
            principal,
            new AuthenticationProperties
            {
                IsPersistent = persistent,
                ExpiresUtc = DateTimeOffset.UtcNow.AddDays(14)
            });
    }

    public List<AccountSummaryModel> ListAccountSummaries() =>
        db.ListAccounts()
          .Select(a => new AccountSummaryModel(a.AccountId, a.Email, a.DisplayName, a.PhoneNumber, a.AccessRole, a.RegisteredAt))
          .ToList();

    public PrivilegeStatusModel GetPrivilegeStatus(string accountId, string accessRole)
    {
        // берем только реальные неаннулированные заказы для расчета уровня
        decimal spent = db.ListOwnerOrders(accountId)
            .Where(o => o.CurrentStage != OrderStage.Cancelled)
            .Sum(o => o.GrandTotal);

        bool isStaff = accessRole == VaultRoles.Director || accessRole == VaultRoles.Curator;
        if (isStaff || spent >= 200_000m)
        {
            return new PrivilegeStatusModel(
                TierName: "Мастер студии",
                NextTierName: "Максимальный уровень",
                TotalSpent: spent,
                NextTierThreshold: 200_000m,
                ProgressPercent: 100,
                FreeDeliveryPrivilege: true,
                RecommendedVoucher: "STUDIO15",
                Perks:
                [
                    "Бесплатная курьерская доставка на любой заказ",
                    "Приоритетная бронь комнаты прослушивания на Покровке, 28",
                    "Бесплатная отстройка инструмента мастером перед выдачей",
                    "Персональный доступ к промокоду STUDIO15 (−15%)"
                ]);
        }

        if (spent >= 50_000m)
        {
            int pct = (int)Math.Clamp(Math.Round((spent - 50_000m) / 150_000m * 100m), 5, 99);
            return new PrivilegeStatusModel(
                TierName: "Резидент",
                NextTierName: "Мастер студии",
                TotalSpent: spent,
                NextTierThreshold: 200_000m,
                ProgressPercent: pct,
                FreeDeliveryPrivilege: true,
                RecommendedVoucher: "VINYL10",
                Perks:
                [
                    "Бесплатная доставка курьером по городу",
                    "Приоритетное уведомление о поступлении редких позиций",
                    "Промокод VINYL10 (−10% от 4 000 ₽)"
                ]);
        }

        int basePct = (int)Math.Clamp(Math.Round(spent / 50_000m * 100m), 0, 99);
        return new PrivilegeStatusModel(
            TierName: "Слушатель",
            NextTierName: "Резидент",
            TotalSpent: spent,
            NextTierThreshold: 50_000m,
            ProgressPercent: basePct,
            FreeDeliveryPrivilege: false,
            RecommendedVoucher: "FREEDELIVERY",
            Perks:
            [
                "Скидка −30% на последние экземпляры со склада (< 3 шт.)",
                "Уведомления о поступлении позиций из листа ожидания",
                "Промокод FREEDELIVERY на бесплатную первую доставку"
            ]);
    }
}
