const ep = "ep.php";
const main = document.querySelector('main')
const sourceSelector = document.querySelector('#sourceSelector')
const defaultSource = false; 
const cssUrl = "index.css"
var doc;
var container;
var debugging = true;

window.addEventListener('load', async e => {
	//load local css
	createCSSlinks( cssUrl )
    console.log('init- added css link')
  	//set the tab title
  	document.title = "News"
	await updateSources();
	//sourceSelector.value = defaultSource;
	sourceSelector.addEventListener('change', e => {
		var url =e.target.value;
		updateNews( url );
	})

})

async function updateNews( url ) {

	// url http://<domain>/path/to/rss.xml 
	// The same origin policy is not enforced within server-to-server communication
	//we need to use brainbox as a proxy, to fetch with curl() 
	//pass url to bbx, news-ep, which will use curl to fetch from url
	// bbx wil either parse it and send back JSON data, or just send back the whole XML str
	var urlStr = `${ep}?command=fetch-rss&url=${url}`;
	const res = await fetch( urlStr );
	if( res.ok ) {
		//clear the output
		removeChildren(document.querySelector('#items'));
		//get the text str
		const xml = await res.text();
		//report it
		if( debugging )console.log(xml);
		//parse it
		const domParser = new DOMParser();
		//global doc to help debugging
		doc = domParser.parseFromString( xml, 'text/html'); //nb not text/xml
		
		createTitle(doc);

		//try to find out what the items are called, they are called different things by different people
		//because why make it easy when you can make it really hard?
		if( doc.querySelectorAll("item").length > 0 ) {
			//get the items, and iter, and create article
			for (const item of doc.querySelectorAll("item") ){
				document.querySelector('#items').innerHTML += createArticle(item);
			}
		} else if ( doc.querySelectorAll("entry").length > 0  ) {
			for (const entry of doc.querySelectorAll("entry") ){
				document.querySelector('#items').innerHTML += createArticle(entry);
			}
		}

	} else {
		console.log(res)
	}
}

async function updateSources() {
	//we use a proxy because js won't allow browser to fetch from rss site without cors allowed
	//the rss servers I have seen do NOT allow it, so we go server to server instead
	//also this means that datakey.io can curate the list of rss feeds and keep it current
	const url = `https://datakey.io/api/ep.php?command=news-aggregator`;
	const res = await fetch( url );
	const json = await res.json();
	if(json.errors == 'none') {
		//console.log(json);
		//FIXME this is better done as 
		sourceSelector.innerHTML = `<option value="0" >Choose a feed</option>`;
		sourceSelector.innerHTML += json.data
		.map( src => `<option value="${src.url}">${src.site}: ${src.title}</option>`).join('\n');
	}

}
function createTitle(doc) {
	//we want a feed title, an icon and a link to an article

	//def where we are going to write our output
	var titleBar = document.querySelector('#rss-title');

	//try to find the image, it could be in several places, because who needs consistency?
	var rssImgUrl;
	if( doc.querySelector("url") ) {
		rssImgUrl = doc.querySelector("url").textContent; 
		//the rss img will be the first url in the xml doc, this is a kludge because I can't select atom:link first

	} else if ( doc.querySelector("icon") ) {
		rssImgUrl = doc.querySelector("icon").textContent; 
	}
	//try to find a title, because why would you want to standardise anything, when we can make
	//everything much harder than that, we want to waste time and energy, it's so much more fun
	var title;
	if( doc.querySelector("channel > title") ) {
		title = doc.querySelector("channel > title").textContent;
	} else if( doc.querySelector("title") ) {
		title = doc.querySelector("title").innerText;
	} 

	//clean it if nec
	//BBC at least uses CDATA syntax to confuse and annoy everybody
	var rssFeedTitle = cleanForCDATA( title );

	//add the var to an HTML string and add it to the doc
	var html = `
		<img src="${rssImgUrl}" />
		<span >${rssFeedTitle}</span>`;
	//add it
	titleBar.innerHTML = html;
}
function createArticle(item) {
	//title
	var title = item.querySelector("title").textContent;
	//BBC at least gives us this shit< <![CDATA[Disturbance at London immigration centre]]>
	title = cleanForCDATA(title);
	//date
	//try to find a date, because Lord Knows Why they can't decide what to call it,
	//after all it makes much more sense to have 10 ways of naming the self same thing 
	//if we can sow confusion, then let's set to it
	var pubDate;
	if( item.querySelector("pubdate") ) {
		pubDate = item.querySelector("pubdate").innerText;
	} else if ( item.querySelector("published") ) {
		pubDate = item.querySelector("published").innerText;

	}
	//descr, may or may not have it
	var description = "";
	if( item.querySelector("description") ) description = `<p>${item.querySelector("description").innerText}</p>`;
	//author, may or may not have it
	var author;
	if( item.querySelector("author") ) {
		console.log("we have an author for this item");
		if( item.querySelector("author > name") ) {
			author = item.querySelector("author > name").innerText;
		} else {
			author = item.querySelector("author").innerText;
		}
	}
	//link
	var link;
	if( item.querySelector("a") ) {
		link = item.querySelector("a").href;
	} else if (item.querySelector("link") ) {
		link = item.querySelector("link").href;
	}
	//bbc
	if( item.querySelector("guid") ) link = item.querySelector("guid").innerText;

	return `
		<div class="article">
		    <a href="${link}" target="_blank" >
				<h2>${title}</h2>
				${description}
				<p>Published: ${pubDate}</p>
		    </a>
		</div>
	`;
}
function cleanForCDATA(str) {
	console.log("trying to clean this ", str )
	
	var clean = str.replace( "<![CDATA[", "" ); //some feeds have this which is so unnecessary it hurts me
	clean = clean.replace( "]]>", "" ); //the back end of this nonsense
	return clean;
}
//report succ loading
console.log('news app js loaded')
