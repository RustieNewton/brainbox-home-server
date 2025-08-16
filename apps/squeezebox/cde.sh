#! /bin/bash

#exit if any command fails
# TODO run a cleanup function on tmp wav files before exit
set -e

#some var
FORMAT=$1 # 1st arg  eg .ogg 
DESTDIR=$2  # 2nd arg eg /srv/music/album_name
LOG=$3  # 3rd arg eg /var/www/brainbox/apps/squeezebox/logs/squeezebox.log
TEMPDIR=$4  # 4th arg eg /tmp

minimumsize=500000 #500kb min size of ripped track, to filter out track 0, which appears to be a quirky non-audio track

#change dir
cd $TEMPDIR  || exit 1

#find the device name, it varies from load to load, sr0, sg0, sr1 has been seen already
#we need the 1st 3 char of the line containing 'rom' from the output of lsblk, so ...
device=$(lsblk | sed -n '/rom/p' | cut -c -3)

# write tracks to PWD which is TEMPDIR, sudo command, q=quiet, no output, X bail on any reading err, B split into tracks  TODO add back -q when finished testing
#-X means abort if fails and del track, this doesn't seem to work
# sudo is req to read the ODD
echo "starting to copy audio CD tracks to wav files with cdparanoia to $TEMPDIR" >> $LOG
sudo cdparanoia -d "/dev/$device" -XB
echo "finished copying CD to wav format in $TEMPDIR" >> $LOG

#transcode
for filename in *.cdda.wav; #list of basenames only, no path, in curr dir, which is why we cd into /tmp
	do
		#skip small files
		filesize=$(wc -c < "$filename");
		if [ $filesize -lt $minimumsize ]; then
		   continue
		fi
		#-hide_banner  -loglevel warning -channel_layout stereo   removed from ffmpeg str for debugging
		echo "transcoding $filename to $DESTDIR" >> $LOG
		ffmpeg  -hide_banner -loglevel error -i "$TEMPDIR/$filename" -b:a 96K "$DESTDIR/${filename//cdda.wav/$FORMAT}"
  	done

#delete the original wav files, rm is sudo
echo "cleaning up ripped wav files from $TEMPDIR" >> $LOG
for filename in *.cdda.wav;
	do
		sudo rm "$filename" # is sudo needed? the files are in /tmp and owned by apache
	done
echo "finished cleaning up" >> $LOG

#write something to a rip log
echo "finished transcoding" >> $LOG

#eject takes an arg like sr0 sr1 sg0 without /dev path
sudo eject $device || exit 1

echo "CD ejected "  >> $LOG

exit 0