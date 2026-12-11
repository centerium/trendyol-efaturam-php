# Güvenlik Politikası

## Bildirme

Güvenlik açıklarını **public issue olarak açmayın**. GitHub'ın
[Private Vulnerability Reporting](https://github.com/centerium/trendyol-efaturam-php/security/advisories/new)
özelliğini kullanın veya info@centerium.net adresine e-posta gönderin.

48 saat içinde dönüş, doğrulama sonrası makul bir sürede yama vermeye çalışırız.

## Bu paketi kullanırken

- **API kimlik bilgileri:** `Config` içindeki e-posta/parola yalnızca `signIn`
  için kullanılır. Bunları asla loglamayın ve kaynağınızda düz metin saklamayın.
- **Token saklama:** `Contracts\TokenStore` uygulamanız token'ları **şifreli**
  tutmakla yükümlüdür (ör. AES-256). Çekirdek bunu garanti etmez; ham token'ı
  `client->accessToken()` ile siz alırsınız.
- **Fatura verisi:** Kimlik numarası, ad, adres kişisel veridir (KVKK/GDPR).
  HTTP hata gövdeleri exception mesajlarına gömülür — loglarınızı buna göre
  filtreleyin veya ham gövdeyi (`ApiRequestFailed::$rawBody`) saklamayın.
- Bağımlılık taramasını CI'ınıza ekleyin: `composer audit`.
