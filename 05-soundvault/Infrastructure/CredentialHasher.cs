using System.Security.Cryptography;
using System.Text;

namespace SoundVault.Web.Infrastructure;

public static class CredentialHasher
{
    private static readonly byte[] VaultPepper = Encoding.UTF8.GetBytes("SoundVault_Analog_PBKDF2_2026_Studio_Key_#71");

    public static string ComputeDigest(string rawSecret)
    {
        byte[] derived = Rfc2898DeriveBytes.Pbkdf2(
            Encoding.UTF8.GetBytes(rawSecret),
            VaultPepper,
            iterations: 110_000,
            HashAlgorithmName.SHA256,
            outputLength: 32);
        return Convert.ToBase64String(derived);
    }

    public static bool Matches(string rawSecret, string storedDigest)
    {
        if (string.IsNullOrEmpty(storedDigest)) return false;
        try
        {
            byte[] candidate = Convert.FromBase64String(ComputeDigest(rawSecret));
            byte[] expected = Convert.FromBase64String(storedDigest);
            return candidate.Length == expected.Length && CryptographicOperations.FixedTimeEquals(candidate, expected);
        }
        catch (FormatException)
        {
            return false;
        }
    }
}
