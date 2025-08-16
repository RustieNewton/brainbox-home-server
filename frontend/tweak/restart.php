<?php

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER['DOCUMENT_ROOT'] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>
<section class="main-content" >

	<div class="titleHeader ">
		Control your services
	</div>

	<div class="subTitleHeader">
		<a href="index.php">Go back</a> 
	</div>


	<div id="main" class="bb-container">

		<h4>Brainbox has several programs (services) which make it special.  You can turn them on or off here.</h4>

		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Brainbox service</h3>
			<p class="w3-small">Your clever box of tricks is called Brainbox.</p>
			<p>It was put together by Rustie Newton</p>
			<button id="r-bb"  class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-bb" class="bb-btn colour2 textcolour5">Shut down</button>
		</div>

		<!-- APACHE -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Web service</h3>
			<p>Your web service is called Apache, it was provided by the Apache Foundation</p>
			<button id="r-apache" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="stat-apache" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!-- R SYNC -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>CopyBox - Your backup service</h3>
			<p>It is an rsync server written by Andrew Tridgell, Paul Mackerras and Wayne Davison</p>
			<button id="r-rsync" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-rsync" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-rsync" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-rsync" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!-- FAIL2BAN -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Safe Box - Your internet security service</h3>
			<p>It is based on fail2ban originally written by Cyril Jaquier until 2010, and many contributors</p>
			<button id="r-fail2ban" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-fail2ban" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-fail2ban" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-fail2ban" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!-- ASTERISK -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>PhoneBox - Your telephone service</h3>
			<p>The core server was written by Mark Spencer, and improved by many others</p>
			<button id="r-asterisk" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-asterisk" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-asterisk" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-asterisk" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!-- POSTFIX EMAIL -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>PostBox - Your email service</h3>
			<p>It is based on Postfix, written by Wietse Venema at IBM Thomas J. Watson Research Center</p>
			<button id="r-postfix" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-postfix" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-postfix" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-postfix" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- ######################## RUSTIE SERVICES ################################ -->
		<!-- babble  -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Babble - Your peer to peer service</h3>
			<p>It was written by Rustie Newton</p>
			<button id="r-babble" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-babble" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-babble" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-babble" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- backup routine -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>StorageBox - Your file and data backup service</h3>
			<p>It was written by Rustie Newton</p>
			<button id="r-backup" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-backup" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-backup" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-backup" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!--  chatterbox -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Chatterbox - a natural language engine </h3>
			<p>It was written by Rustie Newton</p>
			<button id="r-chatterbox" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-chatterbox" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-chatterbox" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-chatterbox" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- ddns  -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>StaticBox - Your dynamic DNS service</h3>
			<p>Written by Rustie Newton, my goodness she has been busy</p>
			<button id="r-ddns" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-ddns" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-ddns" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-ddns" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- fileProcessor  -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Pandoras Box - Your file upload processing service.</h3>
			<p>It was designed by Rustie Newton and written by paid devs</p>
			<button id="r-upload" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-upload" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-upload" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-upload" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		

		<!-- hostnameMaintainer -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px; ">
			<h3>Hostname maintainer</h3>
			<p>Written by the delectable Rustie Newton</p>
			<button id="r-hostnameMaintainer" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-hostnameMaintainer" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-hostnameMaintainer" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-hostnameMaintainer" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- meterbox meter reader -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Meterbox - utility meter reader service</h3>
			<button id="r-meter" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-meter" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-meter" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-meter" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!--  moneybox -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Moneybox - your account processing service</h3>
			<p>It was written by the outrageous Rustie Newton</p>
			<button id="r-moneybox" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-moneybox" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-moneybox" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-moneybox" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!--  switchbox -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>SwitchBox - Your smart switch service</h3>
			<p>Written by Rustie Newton</p>
			<button id="r-switchbox" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-switchbox" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-switchbox" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-switchbox" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!--  signalbox -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>SignalBox - Your webRTC signalling service</h3>
			<p>It was written by Rustie Newton</p>
			<button id="r-rtcSig" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-rtcSig" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-rtcSig" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-rtcSig" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		
		<!--  FaF friends and family remote backup -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>Friends & family backup service</h3>
			<p>It was written by the ravishing Rustie Newton</p>
			<button id="r-faf" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-faf" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-faf" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-faf" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		

		<!-- shutdown button -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px; ">
			<h3>Shutdown button watch</h3>
			<p>Written by the dreamy Rustie Newton</p>
			<button id="r-buttonwatch" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="stat-buttonwatch" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- UPS battery watch -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px; ">
			<h3>Battery watch (uninterruptible power)</h3>
			<p>Written by the practically perfect Rustie Newton</p>
			<button id="r-ups" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="stat-ups" class="bb-btn colour2 textcolour5">Status</button>
		</div>

		<!-- warmbox  -->
		<div style="border: 2px solid var(--colour4);padding5px; margin-bottom: 5px;  ">
			<h3>WarmBox - Your heating control service</h3>
			<p>Designed and written by Rustie Newton</p>
			<button id="r-warmbox" class="bb-btn colour2 textcolour5">Restart</button>
			<button id="s-warmbox" class="bb-btn colour2 textcolour5">Stop</button>
			<button id="st-warmbox" class="bb-btn colour2 textcolour5">Start</button>
			<button id="stat-warmbox" class="bb-btn colour2 textcolour5">Status</button>
		</div>
		

	</div>

</section>
<script src="common.js" ></script>
<script src="tweak.js" ></script>

<?php
  include $_SERVER['DOCUMENT_ROOT'] . "/footer.php";
?>



