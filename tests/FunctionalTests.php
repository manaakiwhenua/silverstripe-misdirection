<?php

namespace nglasl\misdirection\tests;

use nglasl\misdirection\LinkMapping;
use nglasl\misdirection\MisDirectionRequestProcessor;
use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\Controller;
use SilverStripe\Control\Director;
use SilverStripe\Core\ClassInfo;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use SilverStripe\Security\DefaultAdminService;

/**
 *	The misdirection specific functional testing.
 *	@author Nathan Glasl <nathan@symbiote.com.au>
 */

class FunctionalTests extends FunctionalTest
{

    protected $usesDatabase = true;

    /**
     *	This is to prevent following the request filter's redirect.
     */

    protected $autoFollowRedirection = false;

    /**
     *	The test to ensure the request filter is functioning correctly.
     */

    public function testRequestFilter()
    {

        // Instantiate link mappings to use.

        $mapping = LinkMapping::create(
            [
                'LinkType' => 'Simple',
                'MappedLink' => 'wrong/page',
                'RedirectLink' => 'pending'
            ]
        );
        $mapping->write();
        LinkMapping::create(
            [
                'LinkType' => 'Simple',
                'MappedLink' => 'pending',
                'RedirectLink' => 'correct/page'
            ]
        )->write();

        // The CMS module needs to be present to test page behaviour.

        if (ClassInfo::exists(SiteTree::class)) {

            // This is required to support multiple sites.

            $this->logInAs(DefaultAdminService::create()->findOrCreateDefaultAdmin());
            $parentID = 0;

            // Instantiate pages to use.

            $first = SiteTree::create(
                [
                    'URLSegment' => 'wrong',
                    'ParentID' => $parentID
                ]
            );
            $first->writeToStage('Stage');
            $first->publishRecursive();
            $second = SiteTree::create(
                [
                    'URLSegment' => 'page',
                    'ParentID' => $first->ID
                ]
            );
            $second->writeToStage('Stage');
            $second->publishRecursive();
        }

        // Determine whether the enforce misdirection is functioning correctly.

        $response = $this->get('wrong/page');
        $this->assertEquals(301, $response->getStatusCode());
        $this->assertEquals('/correct/page', $response->getHeader('Location'));

        // The CMS module needs to be present to test page behaviour.

        if (ClassInfo::exists(SiteTree::class)) {

            // Update the default enforce misdirection.

            Config::modify()->set(MisDirectionRequestProcessor::class, 'enforce_misdirection', false);

            // Determine whether the page is now matched.

            $response = $this->get('wrong/page');
            $this->assertEquals(200, $response->getStatusCode());
            $this->assertEquals(null, $response->getHeader('Location'));

            // Instantiate a fallback to use.

            $first->Fallback = 'Nearest';
            $first->writeToStage('Stage');
            $first->publishRecursive();

            // The database needs to be cleaned up to prevent further testing conflict.

            $second->deleteFromStage('Live');
            $second->deleteFromStage('Stage');
            $mapping->delete();

            // Determine whether the fallback is matched.

            $response = $this->get('wrong/page');
            $this->assertEquals(303, $response->getStatusCode());
            $this->assertEquals('/wrong/?misdirected=1', $response->getHeader('Location'));
        } else {

            // The database needs to be cleaned up to prevent further testing conflict.

            $mapping->delete();
        }

        // Instantiate a director rule to use.

        Config::modify()->set(Director::class, 'rules', [
            'wrong/page' => Controller::class
        ]);

        // Determine whether the director rule is matched.

        $response = $this->get('wrong/page');
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals(null, $response->getHeader('Location'));
    }

}
