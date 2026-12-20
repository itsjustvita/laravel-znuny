# Znuny configuration for the laravel-znuny integration suite.
package Kernel::Config;

use strict;
use warnings;
use utf8;

sub Load {
    my $Self = shift;

    $Self->{DatabaseHost} = 'db';
    $Self->{Database}     = 'znuny';
    $Self->{DatabaseUser} = 'znuny';
    $Self->{DatabasePw}   = 'znuny';
    $Self->{DatabaseDSN}  = "DBI:mysql:database=$Self->{Database};host=$Self->{DatabaseHost};";

    # The Dockerfile replaces /opt/znuny with /opt/otrs for Znuny 6, which lives there.
    $Self->{Home} = '/opt/znuny';

    $Self->{FQDN}       = 'localhost';
    $Self->{SystemID}   = '10';
    $Self->{AdminEmail} = 'admin@example.com';
    $Self->{SecureMode} = 1;

    # Test data uses example.com addresses, which Znuny rejects by default.
    $Self->{CheckEmailAddresses} = 0;

    $Self->{'LogModule'}          = 'Kernel::System::Log::File';
    $Self->{'LogModule::LogFile'} = '/opt/znuny/var/log/znuny.log';

    return 1;
}

use Kernel::Config::Defaults;    # import Translatable()
use parent qw(Kernel::Config::Defaults);

1;
