# NetAegis

NetAegis — tashkilot tarmog‘idagi aktivlarni inventarizatsiya qilish, audit checklistini yuritish, vakolatli aktivlarni xavfsiz TCP orqali tekshirish va zaifliklarni tuzatish jarayonini boshqarish uchun o‘zbek tilidagi Laravel + Inertia + React ish paneli.

## Imkoniyatlar

- Administrator, auditor, tarmoq muhandisi va rahbar rollari, server tomonda Policy bilan tekshiriladi.
- Aktivlar, tarmoq segmentlari, auditlar, 46 ta nazorat, checklist dalillari va nazoratdan zaiflik yaratish.
- CVSS v3.1, SLA muddatlari, zaiflik holatlari, taqsimlash, izohlar, risk acceptance va Kanban taxtasi.
- Simulyatsiya va haqiqiy TCP connect skaneri; TLS sertifikatlari va HTTPS sarlavhalarini passiv tarzda tekshiradi.
- Nmap XML va CSV importi, faoliyat/bildirishnomalar, buyruq panelidagi qidiruv, PDF/XLSX/CSV hisobotlar.
- Aktivlar tarmoq xaritasi va saqlanadigan joylashuv koordinatalari.

## Talablar

- PHP 8.3+, Composer 2 va PHP kengaytmalari: `pdo_mysql`, `zip`, `intl`, `gd`, `pcntl`.
- Node.js 20+ va npm.
- MySQL 8.0.
- Docker Compose ixtiyoriy; PHP `zip` kengaytmasi bo‘lmagan tizimlarda ilova runtime’i uchun kerak.

## O‘rnatish

1. PHP va npm paketlarini o‘rnating, muhit faylini yarating:

   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```

2. `.env` ichida MySQL manzili va parolini sozlang. Docker Compose bazasi kerak bo‘lsa:

   ```bash
   docker compose up -d mysql
   ```

   Standart lokal port `33307`, baza `netaegis`, foydalanuvchi `netaegis`, parol `netaegis_local`.

3. Demo ma’lumotlarni yuklang va frontend’ni yig‘ing:

   ```bash
   php artisan migrate:fresh --seed
   npm run build
   ```

4. Ishlab chiqish rejimi:

   ```bash
   composer run dev
   ```

   Ilova `http://127.0.0.1:8020` manzilida ochiladi. Buyruq Laravel serveri, navbat ishchisi, scheduler va Vite’ni birga ishga tushiradi.

### PHP `zip` kengaytmasi bo‘lmasa

PHP 8.3 va kerakli kengaytmalar bilan runtime image yarating:

```bash
docker compose --profile runtime build app
docker compose --profile runtime run --rm --no-deps app composer install
docker compose --profile runtime up -d mysql app queue scheduler
npm run dev
```

Bu usul `http://127.0.0.1:8020` da PHP runtime, navbat va scheduler’ni ishga tushiradi; Vite host tizimda ishlaydi. Migratsiya va testlarni ham shu PHP image’da bajaring:

```bash
docker compose --profile runtime run --rm --no-deps app php artisan migrate:fresh --seed
docker compose --profile runtime run --rm --no-deps --user 1000:1000 -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e DB_URL= app php artisan test
```

Testlar `phpunit.xml` orqali alohida SQLite xotira bazasida ishlaydi; ilovaning MySQL demo bazasiga tegmaydi.

## Demo hisoblar

| Rol | Login | Parol |
|---|---|---|
| Administrator | `admin@netaegis.test` | `Admin#12345` |
| Auditor | `auditor@netaegis.test` | `Password#123` |
| Tarmoq muhandisi | `engineer@netaegis.test` | `Password#123` |
| Ikkinchi muhandis | `engineer2@netaegis.test` | `Password#123` |
| Rahbar | `manager@netaegis.test` | `Password#123` |

Demo parollarni internetga ochiq muhitda ishlatmang.

## Skanerlash xavfsizligi

- Aktivga skanerlash vakolati va asosini qayd etish talab qilinadi. Shaxsiy IPv4 manzillar va loopback ruxsat etiladi; ochiq manzillar standart holatda bloklanadi. Link-local, multicast va maxsus manzillar bloklanadi.
- Haqiqiy drayver faqat `stream_socket_client` orqali TCP ulanishini, banner, TLS sertifikat va HTTP sarlavhalarini tekshiradi. Shell, `nmap` chaqiruvi, ekspluatatsiya, parol sinash yoki DoS kodi yo‘q.
- Taqdimot uchun `.env` dagi `SCAN_DRIVER=simulated` rejimini ishlating. Haqiqiy tekshiruvda faqat yozma ruxsat olingan aktivlarni tanlang.
- `SCAN_ALLOW_PUBLIC=true` qiymatini faqat Administrator ruxsati bilan, aniq tasdiqlangan ish doirasida yoqish mumkin.

## Tuzilma va tekshiruvlar

- `app/Models`, `app/Http`, `app/Services`, `app/Jobs` — Laravel domen qatlami.
- `resources/js/pages` — Inertia sahifalari; `resources/js/locales/uz.ts` — interfeys tarjimalari.
- `database/migrations`, `database/seeders` — sxema va demo ma’lumotlar.
- `docs/DECISIONS.md` — muhit va arxitektura qarorlari.

```bash
php artisan test
./vendor/bin/pint --test
npm run test
npm run typecheck
npm run lint
npm run build
```

## Taqdimot ssenariysi

1. Auditor sifatida kirib dashboard va audit ro‘yxatini ko‘ring.
2. Aktiv tanlab audit yarating, checklistni to‘ldiring va nomuvofiqlikdan zaiflik oching.
3. Ruxsatli aktivlarda simulyatsiya skanini ishga tushirib jonli jurnal va qoidalar natijasini ko‘ring.
4. Zaiflikni muhandisga tayinlang; muhandis Kanban orqali tuzatishni boshlasin va qayta tekshiruvga yuborsin.
5. Auditor tekshiruvni yopib, hisobotlar bo‘limidan PDF yoki jadvalni yuklab olsin.

## Loyiha tasvirlari

### Kirish sahifasi

![NetAegis kirish sahifasi](docs/screenshots/login.png)

### Boshqaruv paneli — 1440 px

![NetAegis dashboard, desktop](docs/screenshots/dashboard-1440.png)

### Boshqaruv paneli — 320 px

![NetAegis dashboard, mobil](docs/screenshots/dashboard-320.png)

### Boshqaruv paneli — 1920 px

![NetAegis dashboard, keng ekran](docs/screenshots/dashboard-1920.png)

### To‘q mavzu

![NetAegis dashboard, to‘q mavzu](docs/screenshots/dashboard-dark-1440.png)
