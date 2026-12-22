# Guides: sources

The guides are in `database/seeders/data/guides.php`. Each item shows its source and "Last checked" date in the app.
Pages were read on **2026-12-06** unless another date is given. **No prices, and no legal, immigration, medical or tax advice.**

## 1. Official pages used (confirmed)

| Source | What it confirms | Used in |
|---|---|---|
| İstanbulkart, mobile app page: <https://istanbulkart.istanbul/mobil> | You can pay for all public transport inside Istanbul with a QR code in İstanbulkart Mobil, and top up in the app without cash or a physical loading point. | Student, Business, Visitor ("The transport card") |
| İstanbulkart, "Our cards": <https://istanbulkart.istanbul/kartlarimiz> | "Ulaşım ve alışverişlerinde tek kart" (one card for transport and shopping). | Same item |
| İstanbulkart, announcement dated 1 Sep 2026: <https://istanbulkart.istanbul/duyurular/detay?id=2768> | Student İstanbulkart applications are **online only**, via Bireysel İşlemler → Kart Başvurusu → Öğrenci. The card is delivered to an address or picked up at a branch. **No delivery outside Istanbul.** | Student ("Student card") |
| Göç İdaresi Başkanlığı, "İkamet İzinleri": <https://www.goc.gov.tr/ikamet-izinleri> | The official residence-permit page exists, with this title. Used as a **link only**. The page text did not load, so nothing else is claimed. | Student ("Residence permits") |
| 112 Acil Çağrı ve Koordinasyon Genel Müdürlüğü, "Hakkımızda": <https://www.112.gov.tr/hakkimizda> | Different emergency numbers were joined under the **single number 112**. It works 7/24 in all 81 provinces (since the end of 2023). It offers help in four foreign languages: German, **Arabic**, **English** and Russian. | All three ("Emergency: 112") |
| İstanbul Havalimanı (read 2026-12-05, see `docs/airports-sources.md`): <https://www.istairport.com/en/airport/airport-transportation> | M11 links Gayrettepe and Istanbul Airport. | Business ("The two airports") |

Items whose source is **TripMate** only explain how the app works (Route, the driver card, phrases, My base, plans, sharing). They link to the app page.

## 2. Looked for, but NOT confirmed (left out of the guides)

| Topic | Why it is left out |
|---|---|
| Who can get a Student İstanbulkart, and whether **international students** can | Not stated on the pages read. The guide tells students to ask their university's international office. |
| How student fares work (discount size, rules) | Not confirmed, and prices are not shown anyway. |
| Paying with a **contactless bank card** at gates, buses or ferries | No official page read says so. metro.istanbul and sehirhatlari.istanbul could not be opened (timeout / 403). |
| Transfer discount (aktarma) and its time window | Not found. The fare page tabs did not load. |
| Where visitors can buy a card (Biletmatik machines, kiosks) | Not found on the pages read. |
| Personalised card and getting the balance back if lost | Not found. |
| Residence-permit types, the student permit, the e-ikamet site | goc.gov.tr page text did not load, en.goc.gov.tr gave errors, and e-ikamet.goc.gov.tr did not open. **Link only, no details.** |
| Whether 112 calls are free, or work without a SIM card | Not stated on the 112 page. Not claimed. |
| Line 157 | On turkiye.gov.tr it is an **anti-human-trafficking** hotline, not a general help line. Not used. |

## 3. Pages that could not be opened (2026-12-06)

- metro.istanbul, ibb.istanbul: timed out
- sehirhatlari.istanbul: 403
- afad.gov.tr: certificate error
- icisleri.gov.tr: 500
- e-ikamet.goc.gov.tr: did not open
- en.goc.gov.tr: 500
