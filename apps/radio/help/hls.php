<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="landing">

	<section class="titleHeader">
		<i class="fa fa-podcast" ></i> Radio player
	</section>

	<section class="subTitleHeader" >
		<span onclick="window.location.href='index.php'" >Go back</span>
	</section>
	
	<main class="main-content">
<pre>
HLS (HTTP Live Streaming) is a media streaming protocol developed by Apple for delivering video and audio content over the internet. It is widely used for streaming media to web browsers, mobile devices, and smart TVs.

### **Key Features of HLS:**
1. **Adaptive Bitrate Streaming (ABR)** – HLS automatically adjusts video quality based on network conditions, ensuring smooth playback even on fluctuating connections.
2. **Segmented Streaming** – The video is broken into small chunks (typically a few seconds long), making playback more efficient and reducing buffering.
3. **Playlist-Based (M3U8 Files)** – HLS uses `.m3u8` playlist files to provide URLs to video segments, enabling seamless switching between quality levels.
4. **Wide Compatibility** – Supported by most modern browsers, including Safari, Chrome, Edge, and Firefox, as well as iOS and Android devices.
5. **CDN-Friendly** – Works well with Content Delivery Networks (CDNs), allowing efficient global content distribution.

### **How HLS Works:**
1. The media file is encoded into multiple quality levels (bitrates).
2. The video is split into short segments (e.g., 5-10 seconds).
3. An **M3U8 playlist file** lists available segment URLs.
4. The browser or player fetches and plays the segments dynamically, adjusting quality as needed.

### **HLS vs. Other Streaming Protocols:**
- **HLS vs. DASH:** DASH (Dynamic Adaptive Streaming over HTTP) is an alternative that works across various platforms, but HLS has better support on Apple devices.
- **HLS vs. RTMP:** RTMP (Real-Time Messaging Protocol) is a low-latency streaming protocol used for live broadcasts, but HLS is more compatible with modern browsers.

HLS is a widely used standard for delivering high-quality streaming content efficiently to browsers and mobile devices. 🚀
</pre>
<?php 
 include $webUIRoot .  "footer.php";
?>

	</main>
</section>

