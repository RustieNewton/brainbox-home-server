<?php
/*
    navigation for accounts payable / creditors
    creditors-nav.php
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
		People you pay more than once
	</div>

	<div class="subTitleHeader" >
        <a href="landing.php" >Go back</a>
	</div>


	<div class="finished-container">

        <a href="../suppliers-add.php" >
            <button>
                Add
            </button>
        </a>
        <a href="../suppliers-list.php" >
            <button>
                Change
            </button>
        </a>
        <a href="../suppliers-list.php" >
            <button>
                Remove
            </button>
        </a>

        <a href="../suppliers-transactions.php" >
            <button>
                Transactions
            </button>
        </a>
 	</div>

</section>
