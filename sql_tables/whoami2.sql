
use whoami2;

CREATE TABLE hosts (
  IP varchar(15) NOT NULL default '',
  IPnum bigint(20) NOT NULL default '0',
  Hostname varchar(30) default NULL,
  Domain varchar(45) default NULL,
  Owner varchar(12) default NULL,
  Department varchar(20) default NULL,
  Purpose varchar(20) default NULL,
  Notes varchar(255) default NULL,
  PRIMARY KEY  (IPnum)
) TYPE=MyISAM;

--
-- Table structure for table 'subnets'
--

CREATE TABLE subnets (
  subnet varchar(15) NOT NULL default '',
  cidr int(11) NOT NULL default '0',
  description varchar(255) NOT NULL default '',
  monitored tinyint(4) NOT NULL default '0',
  PRIMARY KEY  (subnet)
) TYPE=MyISAM COMMENT='This table contains a list of subnets that whoami will admin';

--
-- Table structure for table 'uptime'
--

CREATE TABLE uptime (
  Date date NOT NULL default '0000-00-00',
  IP varchar(15) NOT NULL default '',
  Replies int(11) NOT NULL default '0',
  PRIMARY KEY  (Date,IP)
) TYPE=MyISAM;

--
-- Table structure for table 'uptime_attempts'
--

CREATE TABLE uptime_attempts (
  Date date NOT NULL default '0000-00-00',
  Subnet varchar(20) NOT NULL default '207.69.180.0',
  Attempts int(11) NOT NULL default '0',
  PRIMARY KEY  (Date,Subnet)
) TYPE=MyISAM;

