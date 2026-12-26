package Cpanel::API::SeaksesSitePreview;

# UAPI functions of the plugin. They run as the cPanel user and hand the work to the admin module.

use strict;
use warnings;

use Cpanel::AdminBin::Call ();

our %API = (
    create => { needs_feature => 'sitepreview' },
    info   => { needs_feature => 'sitepreview', allow_demo => 1 },
);

sub info {
    my ( $args, $result ) = @_;
    $result->data( scalar Cpanel::AdminBin::Call::call( 'Seakses', 'SitePreview', 'INFO' ) );
    return 1;
}

sub create {
    my ( $args, $result ) = @_;
    my %in = map { $_ => scalar $args->get($_) } qw(domain lifetime password force);
    $result->data( scalar Cpanel::AdminBin::Call::call( 'Seakses', 'SitePreview', 'CREATE', \%in ) );
    return 1;
}

1;
