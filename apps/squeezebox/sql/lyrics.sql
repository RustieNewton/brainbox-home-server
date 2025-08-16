/*
create a table of lyric text to link to a music track
we leave the lyrics even if we delete the associated track
*/
USE music;
CREATE TABLE lyrics (
	lyricsID INT PRIMARY KEY AUTO_INCREMENT,
	trackID INT,
	songTitle VARCHAR(255),
	artist VARCHAR(255),
	album VARCHAR(255),
	lyricsText TEXT NOT NULL,
	FOREIGN KEY (trackID) REFERENCES music.tracks(trackID) ON DELETE SET NULL 
);

-- insert lyrics
INSERT INTO lyrics 
(trackID,songTitle,artist,album, lyricsText) 
VALUES (?,?,?,?,?);

-- select lyrics or null with related tracks
SELECT tracks.*, lyrics.lyricsID, lyrics.lyricsText 
FROM tracks 
LEFT JOIN lyrics 
USING(trackID) 
WHERE albumID = n
ORDER BY trackNum;

-- select the lyrics for a given track NOT USED
SELECT lyricsID, lyricsText 
FROM lyrics 
WHERE trackID = ?;

-- update the lyrics
UPDATE lyrics 
SET lyricsText = ? 
WHERE lyricsID = ?;