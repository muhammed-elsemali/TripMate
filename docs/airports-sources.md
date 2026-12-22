# Airports: sources

All pages below were read on **2026-12-05**. Only facts from an **official** page are modelled as confirmed.
Everything else is marked `needs_check` in `database/seeders/data/transport.php`, and the app shows
"Check the timetable before you go" when a route uses it. **No prices and no timetables are stored.**

## 1. Official sources (confirmed)

| Source | What it confirms |
|---|---|
| Istanbul Airport, transportation (EN): <https://www.istairport.com/en/airport/airport-transportation> | Metro **M11** stations in order, from Gayrettepe to İstanbul Havalimanı. The Gayrettepe section opened on 29 Jan 2024. Havaist and İETT buses leave from the **transportation floor −2**. The Havaist line to Taksim reaches Beşiktaş "within 15 minutes". |
| Istanbul Airport, public transport (TR): <https://www.istairport.com/havalimani/havalimani-ulasim/sehir-ici/toplu-tasima-ile-ulasim> | The same facts in Turkish. Havaist has 11 lines and İETT has 5. The Halkalı–Arnavutköy part of M11 opened on 20 Jun 2026. |
| Istanbul Airport, arrival guide: <https://www.istairport.com/en/flights/airport-guides/arrival-passenger-guide> | The order of the arrival steps: passport control, then customs. It does **not** give baggage-hall details. |
| Havaist stops: <https://www.hava.ist/duraklar.php> | **HVL-9** Taksim: Taksim, Beşiktaş, Zincirlikuyu, 4. Levent, Istanbul Airport. **HVL-6** Kadıköy: Kadıköy, Acıbadem Metro, Yenisahra, Tepeüstü, Istanbul Airport. |
| Havabüs Taksim: <https://www.havabus.com/yolcuservisi/taksim-sabihagokcenhavalimani.aspx> | Leaves from the Gezi Parkı metro exit in Taksim. About 1.5 hours to Sabiha Gökçen. |
| Havabüs Kadıköy: <https://www.havabus.com/yolcuservisi/kadikoy-sabihagokcenhavalimani.aspx> | Leaves from the Rıhtım İETT stops in Kadıköy. About 60 minutes to Sabiha Gökçen. |
| Metro İstanbul, M4 line: <https://www.metro.istanbul/Hatlarimiz/HatDetay?hat=M4> | 23 stations from Kadıköy to Sabiha Gökçen Havalimanı, about 52 minutes, 06:00–00:00, change to Marmaray at Ayrılık Çeşmesi. ⚠ Read through a search-engine summary, because the page timed out when opened directly. |
| 112 Emergency (AFAD / <https://www.112.gov.tr>) | 112 is the single emergency number in Türkiye. ⚠ Read through a search-engine summary, because the pages returned errors when opened directly. |

## 2. Not confirmed (marked `needs_check`, or approximate)

| Item | Value in the app | Where it came from |
|---|---|---|
| M11 travel time Gayrettepe ↔ IST | 30 min | News reports (FTN, NTV), not official |
| M11 fare | normal fare units | It may cost more than a normal ride: check |
| M2 ↔ M11 change at Gayrettepe | normal transfer | One source says the underground walk is about 450 m. Disputed. |
| M2 Taksim → Gayrettepe / → Levent | 8 / 3 min | Our split of the old 11 min Taksim → Levent time |
| Gayrettepe coordinates | 41.069165, 29.010928 | Wikipedia |
| Havaist HVL-9 Taksim → IST | 90 min (Beşiktaş → IST 75) | Travel guides and news, not official (the timetable page did not load) |
| Havaist HVL-6 Kadıköy → IST | 120 min | A 2026 news guide |
| Havabüs times | 90 / 60 min | Official, but "approximately"; traffic changes them a lot |
| Airport-bus fare | 4 fare units (placeholder) | Not used for a price. The app says these buses sell their own, more expensive ticket. |
| Airport coordinates | 41.2753, 28.7519 (IST) · 40.8986, 29.3092 (SAW) | Approximate reference points |
| IST district | Arnavutköy | General knowledge, not checked on an official page |
| Sabiha Gökçen official site | — | <https://www.sabihagokcen.aero> returned 403 (blocked), so nothing from it is used |
| Baggage-hall and sign details | not shown | No official source found; the guide only says "collect your bags" |
| Havaist HVL-13 (Sultanahmet) | **not modelled** | It is on the stops page, but a blog says it only recently came back. Not sure it runs. |
| M11 closure 14–18 June 2026 | ended | News: the line reopened on 19/20 June. Check again before release. |

## 3. What is deliberately NOT in the app

- **No prices** (not for metro, buses or taxis) and **no timetables** (first or last departure, frequency).
- **Taxis** are an information card only, not a route: "price and time depend on traffic", ask for the meter (*taksimetre*).
- Waiting time at stops and the walk inside the terminal are not included in the times.
