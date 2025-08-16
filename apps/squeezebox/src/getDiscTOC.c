#include <stdio.h>
#include "discid.h"

int main( int argc, char *argv[] )
{
	//set up the obj
	DiscId *disc = discid_new();

	//get the dev path from args
	char* device = argv[1]; // ie /dev/sr0

	//CHECK FOR READING ERR
	if ( discid_read_sparse(disc, device, 0) == 0 ) {
	    fprintf(stderr, "Error: %s\n", discid_get_error_msg(disc));
	    return 1;
	}
	//get toc string
	//The string has following values separated by space: first track number last track number total length in sectors offset of 1st track offset of 2nd track ...
	//Example: "1 7 164900 150 22460 50197 80614 100828 133318 144712"
	printf( "%s", discid_get_toc_string(disc) );

	discid_free(disc);

	return 0;

}

