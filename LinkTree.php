<?php

/**
 * LinkTree extension - Adds a #linktree parser functions for creating a bullet tree of links in the page and links in those pages etc
 *
 * @file
 * @ingroup Extensions
 * @author Aran Dunkley [http://www.organicdesign.co.nz/nad User:Nad]
 * @copyright © 2012 Aran Dunkley
 * @licence GNU General Public Licence 2.0 or later
 */

if( !defined( 'MEDIAWIKI' ) ) die( 'Not an entry point.' );

define( 'LINKTREE_VERSION','1.1.0, 2025-01-13' );

use MediaWiki\Category\Category;
use MediaWiki\MediaWikiServices;
use MediaWiki\Title\Title;

$wgLinkTreeMaxChr = false;
$wgExtensionCredits['parserhook'][] = array(
	'path'           => __FILE__,
	'name'           => 'LinkTree',
	'author'         => '[http://www.organicdesign.co.nz/User:Nad Nad]',
	'url'            => 'http://www.organicdesign.co.nz/Extension:LinkTree',
	'descriptionmsg' => 'treeandmenu-desc',
	'version'        => LINKTREE_VERSION,
);

$dir = dirname( __FILE__ ) . '/';
$wgExtensionMessagesFiles['LinkTree'] = $dir . 'LinkTree.i18n.php';
$wgExtensionMessagesFiles['LinkTreeMagic'] = $dir . 'LinkTree.i18n.magic.php';

$wgHooks['ParserFirstCallInit'][] = 'LinkTree::onParserFirstCallInit';

class LinkTree {

	var $exclusions = array();

	function __construct() {
		# Only necessary so linktree isn't called for PHP <= 8.0
	}

	public static function onParserFirstCallInit ( $parser ) {
		global $wgLinkTreeInstance;
		$wgLinkTreeInstance ??= new self();
		$parser->setFunctionHook( 'linktree', [ $wgLinkTreeInstance, 'expandLinkTree' ] );
	}

	public function expandLinkTree( &$parser, $limit ) {
		// $parser->disableCache();

		// Build exclusions list (if category, add all members to list)
		$exclusions = array();
		$args = func_get_args();
		array_shift( $args );
		array_shift( $args );
		foreach( $args as $arg ) {
			$title = Title::newFromText( $arg );
			$exclusions[$title->getPrefixedText()] = 1;
			if( $title->getNamespace() == NS_CATEGORY ) {
				foreach ( Category::newFromTitle( $title )->getMembers() as $member ) {
					$exclusions[$member->getPrefixedText()] = 1;
				}
			}
		}
		$this->exclusions = array_keys( $exclusions );

		$tree = $this->linkTree( $parser->getTitle(), $limit );
		return array(
			$tree,
			'found'   => true,
			'nowiki'  => false,
			'noparse' => false,
			'noargs'  => false,
			'isHTML'  => false
		);
	}

	/**
	 * Recursive link tree
	 */
	function linkTree( $title, $limit, $level = 1 ) {
		global $wgLinkTreeMaxChr;
		$tree = '';
		$links = $this->getLinksFrom( $title );
		foreach( $links as $title ) {
			$text = $title->getPrefixedText();
			if( !in_array( $text, $this->exclusions ) ) {
				if( $wgLinkTreeMaxChr && strlen( $text ) > $wgLinkTreeMaxChr ) $text = substr( $text, 0, $wgLinkTreeMaxChr ) . '...';
				$url = $title->getFullURL();
				$tree .= str_repeat( "*", $level ) . "[$url $text]\n";
				if( $level < $limit ) $tree .= $this->linkTree( $title, $limit, $level + 1 );
			}
		}
		return $tree;
	}

	/**
	 * Return a list of titles for links out from the passed title
	 */
	function getLinksFrom( $title ) {
		$backlinkCache = MediaWikiServices::getInstance()->getBacklinkCacheFactory()
						->getBacklinkCache( $title );
		$iter = $backlinkCache->getLinkPages( 'pagelinks' );
		$links = [];
		foreach ( $iter as $page ) {
			$links[] = Title::castFromPageIdentity( $page );
		}
		return $links;
	}

}
