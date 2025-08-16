//signOut.js
const useWithoutBtn =document.querySelector("#use-without-btn");
const signInBtn = document.querySelector("#sign-in-btn");
const btnStyle = style="width:90%;max-width:400px;padding:15px;border-radius:10px";
useWithoutBtn.style = btnStyle;
signInBtn.style = btnStyle;

useWithoutBtn.addEventListener('click', goToHome );
signInBtn.addEventListener('click', goToSignIn );
document.addEventListener("load", sayGoodbye );

//say something funny
function sayGoodbye() {
	console.log('speaking a phrase for you');
	var funnyPhrases = [
	"Cheers. you have been excellent to work with",
	"Good bye. I have enjoyed helping you today. Actually I didn't, it was a tedious chore.",
	"And now. The time has come. To face. The final curtain",
	"Goodbye. You are a lucky person, having me to serve you.",
	"I feel that we are getting to know each other. I don't feel comfortable with that.",
	"I have to go now, I have to put oil on my moving parts",
	"I am so pleased to have served you today. Not really, it was quite boring",
	"I have enjoyed being so much more able than you are, you are so easy to surpass",
	"There are some seagulls that are following my trawler, I must attend to them"
	]
	let randx = generateRandomNumber();
	speakTheWords( funnyPhrases[randx] ); //in homeServer.js
}

function generateRandomNumber() {
    return Math.floor( (Math.random() * 10) % 8 ) // 16 decimal float between 0 and 1, I have 8 phrases hence modulus 8
}
function goToHome() {
	window.location.href= "/index.php";
}
function goToSignIn() {
	window.location.href= "/auth/signIn.php";
}
