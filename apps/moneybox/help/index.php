<?php 

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<div class="w3-container w3-large w3-yellow w3-margin w3-padding">

<h3 >Where do I start?</h3>
<p>1: Get a file of your transactions from your payment provider.</p>
<p>2: Import the file.</p>
<p>3: Relax, you're done.</p>

</div>

<!-- navigation -->
<div class="colour4 textcolour5 w3-large  w3-padding">
<h3>1: Get your transactions file.</h3>
<a href="#1">NatWest</a></br>
<a href="#2">Barclays</a></br>
<a href="#3">HSBC</a></br>
<a href="#4">PayPal</a></br>
</div>

<div class="w3-khaki w3-large w3-margin-top w3-padding">
<h3 id="step2">2: Upload the file.</h3> 
  <ol>
	<li>Click here <a href="/cashflowUpload.php" target="_blank">here</a> (opens in a new tab)</li>
	<li>Click 'Data', then 'Money transactions' 
	<li>Click the 'browse' button to find your file (wherever you saved it)</li> 
	<li>If the file is of credit card transactions, click 'reverse the sign' tickbox.  Credit card statements show
	outgoings as positive (+) and incoming as negative (-), the opposite to bank statements.</li> 
	<li>If your provider is named in the dropdown box, then select their name. 
	<li>Click "Upload"</li>
	<li>Your cashflow is saved to the database, and is accessed <a href="/cashflowList.php">here</a>.</li>
	<li>You can produce a forecast of your bank balance <a href="/cashflowForecast.php">here</a>.</li>
	<li>You can get a summary of your cashflow <a href="/cashflowSummary.php">here</a>.</li>

  </ol>
</p>
</div>

<div id="1" class="w3-grey w3-large w3-margin-top w3-padding">
<h3>NatWest</h3>
<p>Instructions <a href="#" target="_blank">here</a></p>
</div>

<div id="2" class="w3-khaki w3-large w3-margin-top w3-padding">
<h3>Barclays</h3>
<p>Instructions <a href="#" target="_blank">here</a></p>
</div>

<div id="3" class="w3-lime w3-large w3-margin-top w3-padding">
<h3>HSBC</h3>
<p>Instructions <a href="#" target="_blank">here</a></p>
</div>

<div id="4" class="w3-khaki w3-large w3-margin-top w3-padding">
<h3>PayPal</h3>
<p>Here's how to quickly download your account statements. Paypal <a href="https://www.paypal.com/gb/selfhelp/article/how-do-i-download-my-account-statements-faq1007/7" target="_blank" >link</a></p>
<ol>
<li>Click the tab at the top marked "Activity". It looks like this => <a href=paypal1.png target="blank">screenshot</a></li>
<li>Click "Statements" on  the right a few lines down.<a href=paypal2.png target="blank">screenshot</a></li> 
<li>Select "[ ]" It looks like this => <a href=paypal3.png target="blank" >screenshot</a></li>
<li>Choose your dates and click 'request report'.  </li>
<li>It looks like this => <a href=paypal4.png target="blank" >screenshot</a></li>
<li>It should only take a few seconds but they promise to email you to confirm that the csv report (your transactions) is ready.</li></ol>
</div>

</div>
<?php include '../footer.php'; ?>

</body>
</html>
