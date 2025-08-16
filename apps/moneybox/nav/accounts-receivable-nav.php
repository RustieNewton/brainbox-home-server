<?php
/*
    navigation for accounts receivable / debtors
    accounts-receivable-nav.php
    choices are

        add
        change
        delete
			transactions
			    
*/

include $_SERVER['DOCUMENT_ROOT'] . "/header.php";
include $_SERVER["DOCUMENT_ROOT"] . "/htmlHeader.php";
include $_SERVER['DOCUMENT_ROOT'] . "/navBar.php";

?>

<section class="main-content" >

	<div class="titleHeader" >
		People who pay you more than once
	</div>

	<div class="subTitleHeader" >
        <span onclick="window.location='/homebooksLanding.php'" >Accounts landing</span> > 
		<span onclick="window.history.back()" >Go back</span>
	</div>


	<div class="finished-container">

        <a href="../debtors-add.php" >
            <button>
                Add
            </button>
        </a>
        <a href="../debtors-list.php" >
            <button>
                Change
            </button>
        </a>
        <a href="../debtors-list.php" >
            <button>
                Remove
            </button>
        </a>
        <a href="../debtors-transactions.php" >
            <button>
                Transactions
            </button>
        </a>
 	</div>

</section>
