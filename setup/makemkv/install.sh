#! /bin/bash
# makemkv - install from scratch
#consider compiling with ffmpeg
#install with up to date ffmpeg
#https://forum.makemkv.com/forum/viewtopic.php?f=3&t=224
BUILD_DIR="/tmp/makemkv-build"
MKV_VER=1.18.1
BIN_DIR="/usr/local/bin/makemkv"

sudo apt update
sudo apt-get install -y build-essential pkg-config libc6-dev libssl-dev libexpat1-dev libavcodec-dev libgl1-mesa-dev qtbase5-dev zlib1g-dev

mkdir -p $BUILD_DIR
cd $BUILD_DIR

wget https://www.makemkv.com/download/makemkv-oss-${MKV_VER}.tar.gz
wget https://www.makemkv.com/download/makemkv-bin-${MKV_VER}.tar.gz

# oss part
tar xzf makemkv-oss-${MKV_VER}.tar.gz
cd makemkv-oss-${MKV_VER}
./configure  
make 
sudo make install  # where does it install ?
cd $BUILD_DIR

# the binary (headless)
tar xzf makemkv-bin-${MKV_VER}.tar.gz # it is a collection of binaries with prop code from Mike, just move the one we need 
sudo install -m 755 makemkv-bin-${MKV_VER}/bin/armhf/makemkvcon "$BIN_DIR/makemkvcon"

# verify the bin OPTIONAL
echo "[*] verifying the binary"
file "$BIN_DIR/makemkvcon"  ## long string desc, begins ELF 64-bit

# perms   BIG WARNING !!! I have some sudoers files, but I think we can avoid this by making 
# its complicated - but lets make it work

echo "[*] changing perms"
chown -R bbx:www-data $BIN_DIR
chmod -R 755 $BIN_DIR

# control bash script
cp dump_dvd.sh $BIN_DIR

# link to /bin PATH so we can call it without a path - nec ??
ln -s $BIN_DIR/dump_dvd.sh  /bin/dump_dvd

cd $BUILD_DIR

# clean up
rm  $BUILD_DIR/makemkv-oss-${MKV_VER}/*
rm  $BUILD_DIR/makemkv-bin-${MKV_VER}/*
rmdir $BUILD_DIR/makemkv-oss-${MKV_VER}
rmdir $BUILD_DIR/makemkv-bin-${MKV_VER}
rm $BUILD_DIR/makemkv-oss-${MKV_VER}.tar.gz
rm $BUILD_DIR/makemkv-bin-${MKV_VER}.tar.gz
rm $BUILD_DIR
