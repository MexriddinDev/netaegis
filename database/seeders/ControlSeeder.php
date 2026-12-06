<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Control;
use Illuminate\Database\Seeder;

final class ControlSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['NET-FW-01', 'Xavfsizlik devori', 'Firewall‘da "hammasini rad etish" (default deny) qoidasi mavjud', 'Yuqori', 'CIS 12, ISO A.8.20'],
            ['NET-FW-02', 'Xavfsizlik devori', 'Firewall qoidalari kamida yiliga bir marta ko‘rib chiqiladi', 'O‘rta', 'CIS 12, ISO A.8.9'],
            ['NET-FW-03', 'Xavfsizlik devori', '"Any–Any" ruxsat qoidalari yo‘q', 'Yuqori', 'CIS 12, ISO A.8.20'],
            ['NET-FW-04', 'Xavfsizlik devori', 'Firewall boshqaruv paneli faqat boshqaruv tarmog‘idan ochiladi', 'Yuqori', 'CIS 4, ISO A.8.2'],
            ['NET-FW-05', 'Xavfsizlik devori', 'Firewall firmware‘i yangi va qo‘llab-quvvatlanadi', 'Yuqori', 'CIS 7, ISO A.8.8'],
            ['NET-SEG-01', 'Segmentatsiya', 'Serverlar, ofis va mehmon tarmoqlari alohida segmentlarda', 'Yuqori', 'CIS 12, ISO A.8.22'],
            ['NET-SEG-02', 'Segmentatsiya', 'DMZ ichki tarmoqdan firewall bilan ajratilgan', 'Yuqori', 'CIS 12, ISO A.8.22'],
            ['NET-SEG-03', 'Segmentatsiya', 'Mehmon Wi‑Fi ichki resurslarga kira olmaydi', 'Yuqori', 'CIS 12, ISO A.8.22'],
            ['NET-SEG-04', 'Segmentatsiya', 'Boshqaruv (MGMT) tarmog‘i alohida VLAN‘da', 'O‘rta', 'CIS 12, ISO A.8.22'],
            ['NET-ACC-01', 'Kirish va autentifikatsiya', 'Barcha tarmoq qurilmalarida standart parollar almashtirilgan', 'Kritik', 'CIS 4, ISO A.8.5'],
            ['NET-ACC-02', 'Kirish va autentifikatsiya', 'Administrator hisoblari uchun ko‘p omilli autentifikatsiya (MFA)', 'Yuqori', 'CIS 6, ISO A.8.5'],
            ['NET-ACC-03', 'Kirish va autentifikatsiya', 'Har bir administrator uchun shaxsiy hisob (umumiy "admin" yo‘q)', 'O‘rta', 'CIS 5, ISO A.8.2'],
            ['NET-ACC-04', 'Kirish va autentifikatsiya', 'Parol siyosati: kamida 12 belgi, muddati/murakkabligi belgilangan', 'O‘rta', 'CIS 5, ISO A.8.5'],
            ['NET-ACC-05', 'Kirish va autentifikatsiya', 'Ishdan ketgan xodimlar hisoblari o‘z vaqtida o‘chiriladi', 'Yuqori', 'CIS 5, ISO A.5.15'],
            ['NET-ACC-06', 'Kirish va autentifikatsiya', 'Markazlashgan autentifikatsiya (RADIUS/TACACS+/LDAP) ishlatiladi', 'O‘rta', 'CIS 6, ISO A.5.15'],
            ['NET-DEV-01', 'Tarmoq qurilmalari', 'Qurilmalarga SSH orqali kiriladi, Telnet o‘chirilgan', 'Yuqori', 'CIS 4, ISO A.8.24'],
            ['NET-DEV-02', 'Tarmoq qurilmalari', 'Boshqaruv HTTPS orqali, HTTP o‘chirilgan', 'O‘rta', 'CIS 4, ISO A.8.24'],
            ['NET-DEV-03', 'Tarmoq qurilmalari', 'SNMP v3 ishlatiladi yoki SNMP o‘chirilgan (public/private community yo‘q)', 'Yuqori', 'CIS 4, ISO A.8.9'],
            ['NET-DEV-04', 'Tarmoq qurilmalari', 'Ishlatilmayotgan switch portlari o‘chirilgan', 'O‘rta', 'CIS 4, ISO A.8.9'],
            ['NET-DEV-05', 'Tarmoq qurilmalari', 'Port xavfsizligi (port-security / 802.1X) yoqilgan', 'O‘rta', 'CIS 13, ISO A.8.20'],
            ['NET-DEV-06', 'Tarmoq qurilmalari', 'Qurilma konfiguratsiyalari zaxiralanadi va versiyalanadi', 'O‘rta', 'CIS 12, ISO A.8.9'],
            ['NET-WIF-01', 'Wi‑Fi', 'Korporativ Wi‑Fi WPA2‑Enterprise yoki WPA3 bilan', 'Yuqori', 'CIS 12, ISO A.8.21'],
            ['NET-WIF-02', 'Wi‑Fi', 'WEP/ochiq (parolsiz) tarmoqlar yo‘q', 'Kritik', 'CIS 12, ISO A.8.21'],
            ['NET-WIF-03', 'Wi‑Fi', 'Ruxsatsiz (rogue) kirish nuqtalari aniqlash tartibi bor', 'O‘rta', 'CIS 13, ISO A.8.16'],
            ['NET-WIF-04', 'Wi‑Fi', 'WPS o‘chirilgan', 'Past', 'CIS 4, ISO A.8.9'],
            ['NET-PAT-01', 'Yangilanishlar va zaifliklar', 'Tarmoq qurilmalari firmware‘i muntazam yangilanadi', 'Yuqori', 'CIS 7, ISO A.8.8'],
            ['NET-PAT-02', 'Yangilanishlar va zaifliklar', 'Qo‘llab-quvvatlash muddati tugagan (EOL) qurilma/OT yo‘q', 'Yuqori', 'CIS 2, ISO A.8.8'],
            ['NET-PAT-03', 'Yangilanishlar va zaifliklar', 'Zaifliklar skaneri kamida chorakda bir marta ishlatiladi', 'O‘rta', 'CIS 7, ISO A.8.8'],
            ['NET-PAT-04', 'Yangilanishlar va zaifliklar', 'Aktivlar inventari dolzarb va mas‘ullari belgilangan', 'O‘rta', 'CIS 1, ISO A.5.9'],
            ['NET-LOG-01', 'Jurnal va monitoring', 'Tarmoq qurilmalari jurnallari markaziy serverga (syslog/SIEM) yuboriladi', 'Yuqori', 'CIS 8, ISO A.8.15'],
            ['NET-LOG-02', 'Jurnal va monitoring', 'Jurnallar kamida 90 kun saqlanadi', 'O‘rta', 'CIS 8, ISO A.8.15'],
            ['NET-LOG-03', 'Jurnal va monitoring', 'Barcha qurilmalarda vaqt NTP bilan sinxronlangan', 'O‘rta', 'CIS 8, ISO A.8.17'],
            ['NET-LOG-04', 'Jurnal va monitoring', 'Shubhali trafik uchun IDS/IPS yoki monitoring mavjud', 'Yuqori', 'CIS 13, ISO A.8.16'],
            ['NET-BKP-01', 'Zaxira nusxa', 'Muhim konfiguratsiya va ma‘lumotlar zaxira nusxasi olinadi', 'Yuqori', 'CIS 11, ISO A.8.13'],
            ['NET-BKP-02', 'Zaxira nusxa', 'Zaxiradan tiklash sinovi yiliga kamida bir marta', 'O‘rta', 'CIS 11, ISO A.8.13'],
            ['NET-BKP-03', 'Zaxira nusxa', 'Zaxira nusxalari asosiy tarmoqdan alohida saqlanadi', 'O‘rta', 'CIS 11, ISO A.8.13'],
            ['NET-REM-01', 'Masofaviy kirish', 'Masofaviy kirish faqat VPN orqali', 'Yuqori', 'CIS 12, ISO A.6.7'],
            ['NET-REM-02', 'Masofaviy kirish', 'VPN uchun MFA yoqilgan', 'Yuqori', 'CIS 6, ISO A.8.5'],
            ['NET-REM-03', 'Masofaviy kirish', 'RDP/SSH internetdan to‘g‘ridan-to‘g‘ri ochiq emas', 'Kritik', 'CIS 12, ISO A.8.20'],
            ['NET-SVC-01', 'DNS, DHCP, NTP', 'DNS serverlar tashqaridan rekursiv so‘rovga ochiq emas', 'O‘rta', 'CIS 12, ISO A.8.21'],
            ['NET-SVC-02', 'DNS, DHCP, NTP', 'DHCP snooping va ARP himoyasi yoqilgan', 'O‘rta', 'CIS 13, ISO A.8.20'],
            ['NET-SVC-03', 'DNS, DHCP, NTP', 'Veb-filtrlash yoki DNS-filtrlash qo‘llanadi', 'Past', 'CIS 9, ISO A.8.23'],
            ['NET-PHY-01', 'Jismoniy xavfsizlik', 'Server xonasi va kommutatsiya shkaflari qulflangan, kirish jurnali yuritiladi', 'Yuqori', 'CIS 3, ISO A.7.2'],
            ['NET-PHY-02', 'Jismoniy xavfsizlik', 'Ishlatilmayotgan devordagi tarmoq rozetkalari o‘chirilgan/bloklangan', 'Past', 'CIS 12, ISO A.7.2'],
            ['NET-POL-01', 'Hujjat va siyosat', 'Tarmoq xavfsizligi siyosati mavjud va tasdiqlangan', 'O‘rta', 'CIS 14, ISO A.5.15'],
            ['NET-POL-02', 'Hujjat va siyosat', 'Hodisalarga javob berish rejasi (incident response) mavjud', 'O‘rta', 'CIS 17, ISO A.8.16'],
        ];
        foreach ($rows as [$code, $category, $title, $severity, $standards]) {
            Control::updateOrCreate(['code' => $code], [
                'category' => $category, 'title' => $title,
                'description' => $title.'. Ushbu talab tashkilot tarmog‘ida bajarilganini tekshiring.',
                'guidance' => 'Hujjatlar, qurilma sozlamalari va mas‘ul xodim bilan suhbat orqali dalilni tekshiring.',
                'severity_if_failed' => $severity, 'standards' => array_map('trim', explode(',', $standards)), 'is_active' => true,
            ]);
        }
    }
}
