Test locally with:

`docker-compose up`

or

`sudo apt install php-xml`

`php -S localhost:8080`

http://localhost:8080

---

## feature/tags — kesken

Tavoite: jaksokohtaiset pelitägit ja genresuodatus jaksosivulle.

### Mitä on tehty

- `episodes_data.json` — mock data 8 uusimmalle jaksolle (guid → pelit → genret)
- Genre-filtterit jaksolistan yläpuolella, useita voi valita samanaikaisesti
- Genretägit näkyvät jokaisen jaksokortin metarivillä
- Filtterit toimivat yhdessä tekstihaun kanssa

### Mitä pitää vielä tehdä

1. **PHP CLI -skripti** joka lukee RSS-feedin ja ajaa kuvaukset Claude API:n läpi peligentunnistusta varten
2. **IGDB-integraatio** pelien genrejen hakemiseen (ilmainen API, vaatii Twitch-rekisteröinnin)
3. **Cronjob** joka ajaa skriptin kerran vuorokaudessa ja päivittää `episodes_data.json`:n
4. **Harkittavaksi:** genre-filtterit haitarin taakse piiloon ("Näytä rajaukset") jos genrejä kertyy paljon

### Datarakenne (episodes_data.json)

```json
{
  "episode-guid": {
    "games": [
      { "name": "Pelin nimi", "genres": ["Genre1", "Genre2"] }
    ]
  }
}
```