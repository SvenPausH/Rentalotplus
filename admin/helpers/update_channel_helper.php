<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 22 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;

//-------------------------------------------------------------------------------
// Update channel ("Update-Kanal"): stable versions only, or also test versions
//
// Joomla reads updates from the update sites of an extension (#__update_sites, linked in #__update_sites_extensions).
// - The stable update site comes from <updateservers> in the manifest and always stays. It points to the updates.xml
//   of the latest GitHub release; GitHub skips pre-releases there, so it only offers stable versions.
// - With the test channel, a second update site is added. It points to updates-test.xml in the branch update-feed,
//   which the GitHub workflow keeps at the newest version, stable or test.
// Joomla keeps the highest version it finds on all sites of an extension, so with both sites the test channel offers
// the newest version of all, and switching back to stable removes the second site and the updates it found.
//
// This file must not use other Rentalot Plus classes: the installer loads it from the installation package.
//
class LARP_update_channel
{
const CONFIG    = 'update_channel';                // '0' = stable, '1' = test versions
const CATEGORY  = 1;                               // CONFIG_CATEGORY_GENERAL
const ELEMENT   = 'com_rentalotplus';
const STABLE_URL = 'https://github.com/SvenPausH/Rentalotplus/releases/latest/download/updates.xml';
const TEST_URL   = 'https://raw.githubusercontent.com/SvenPausH/Rentalotplus/update-feed/updates-test.xml';
const TEST_NAME  = 'Rentalot Plus (Testversionen)';

//-------------------------------------------------------------------------------
// Is the test channel switched on?
//
static function test_channel()
{
	return self::get_config(self::CONFIG) === '1';
}

//-------------------------------------------------------------------------------
// The update file of the current channel (used by the About page to show the latest version)
//
static function feed_url()
{
	return self::test_channel() ? self::TEST_URL : self::STABLE_URL;
}

//-------------------------------------------------------------------------------
// Make the update sites of the component match the option
// - returns true if something was changed, false if nothing had to be done, null on an error
// - never throws: nothing here may stop the installer or the configuration page
//
static function apply($test = null)
{
	if ($test === null)
		$test = self::test_channel();
	try
		{
		$db = Factory::getDbo();
		$eid = (int) $db->setQuery("SELECT `extension_id` FROM `#__extensions`
			WHERE `element` = ".$db->quote(self::ELEMENT)." AND `type` = 'component'")->loadResult();
		if ($eid == 0)
			return null;

		$test_site_ids = $db->setQuery("SELECT `update_site_id` FROM `#__update_sites` WHERE `location` = ".$db->quote(self::TEST_URL))->loadColumn();
		$linked_ids = $db->setQuery("SELECT `update_site_id` FROM `#__update_sites_extensions` WHERE `extension_id` = $eid")->loadColumn();
		$changed = false;

		if ($test)
			{
			if (empty($test_site_ids))
				{
				$db->setQuery("INSERT INTO `#__update_sites` (`name`, `type`, `location`, `enabled`, `last_check_timestamp`, `extra_query`)
					VALUES (".$db->quote(self::TEST_NAME).", 'extension', ".$db->quote(self::TEST_URL).", 1, 0, '')")->execute();
				$test_site_ids = array((int) $db->insertid());
				$changed = true;
				}
			foreach ($test_site_ids as $id)
				{
				$id = (int) $id;
				$db->setQuery("UPDATE `#__update_sites` SET `enabled` = 1 WHERE `update_site_id` = $id")->execute();
				if (!in_array($id, $linked_ids))
					{
					$db->setQuery("INSERT INTO `#__update_sites_extensions` (`update_site_id`, `extension_id`) VALUES ($id, $eid)")->execute();
					$changed = true;
					}
				}
			}
		else
			{
			foreach ($test_site_ids as $id)
				{
				$id = (int) $id;
				$db->setQuery("DELETE FROM `#__update_sites_extensions` WHERE `update_site_id` = $id")->execute();
				$db->setQuery("DELETE FROM `#__updates` WHERE `update_site_id` = $id")->execute();
				$db->setQuery("DELETE FROM `#__update_sites` WHERE `update_site_id` = $id")->execute();
				$changed = true;
				}
			}

		if ($changed)
			{
			// forget the updates found so far, so the next check offers what the new channel offers
			$db->setQuery("DELETE FROM `#__updates` WHERE `element` = ".$db->quote(self::ELEMENT)." AND `type` = 'component'")->execute();
			$db->setQuery("UPDATE `#__update_sites` SET `last_check_timestamp` = 0
				WHERE `update_site_id` IN (SELECT `update_site_id` FROM `#__update_sites_extensions` WHERE `extension_id` = $eid)")->execute();
			}
		return $changed;
		}
	catch (\Throwable $e)
		{
		return null;
		}
}

static function get_config($name)
{
	try
		{
		$db = Factory::getDbo();
		return $db->setQuery("SELECT `value` FROM `#__rentalot_plus_config` WHERE `name` = ".$db->quote($name))->loadResult();
		}
	catch (\Throwable $e)
		{
		return null;
		}
}

}
