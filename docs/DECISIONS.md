# Qarorlar

- Mahalliy MySQL 8 konteyneri `127.0.0.1:33307` portida ishlaydi; `3307` boshqa loyiha tomonidan ishlatilgani sabab shu port tanlandi. `composer run dev` ilova va Vite’ni hostda ochiq `127.0.0.1:8020` da ishga tushiradi.
- Lokal PHP o‘rnatmasida `ext-zip` yo‘qligi sabab Excel eksporti va to‘liq PHP tekshiruvlari ZIP kengaytmali Docker runtime orqali bajariladi; PHP 8.3 spetsifikatsiya minimumi sifatida saqlanadi.
