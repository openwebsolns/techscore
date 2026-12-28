<?php
namespace model;

use \AbstractUnitTester;
use \DB;
use \mail\TSMailer;
use \mail\senders\InMemoryMailSender;

/**
 * Test the formatting of outgoing e-mail messages.
 */
class DBMailTest extends AbstractUnitTester {

  private $mailSender;

  protected function setUp() {
    $this->mailSender = new InMemoryMailSender();
    TSMailer::setEmailSender($this->mailSender);
  }

  public function testWrapMailBody() {
    $expectations = array(
      // no quotes: same as wordwrap
      "one two three" => "one two\nthree",
      "one\n\ntwo three four" => "one\n\ntwo three\nfour",
      // short quotes are left alone
      "> one\n> two" => "> one\n> two",
      // long quotes are continued with the same prefix
      "> one two three" => "> one two\n> three",
      ">one two three" => ">one two\n>three",
      "> > one two" => "> > one\n> > two",
      "> one\n>\n> two three four" => "> one\n>\n> two\n> three\n> four",
      // only leading markers count
      "one > two three" => "one > two\nthree",
    );
    foreach ($expectations as $input => $expected) {
      $this->assertEquals($expected, DB::wrapMailBody($input, 9));
    }
  }

  public function testMailKeepsQuotedBlock() {
    $quote = "> When can I edit graduation years? I switched majors to computer science after seeing\n"
      . "> the positive impact of Techscore on my community.";
    $body = "Hello,\n\n" . $quote . "\n\nThanks!";

    $this->assertTrue(DB::mail('test@example.com', 'Test', $body));

    $inbox = $this->mailSender->getInbox();
    $this->assertEquals(1, count($inbox));

    $parts = array();
    foreach ($inbox[0]->getAlternatives() as $alternative) {
      $parts[$alternative->getMimeType()] = $alternative->getContent();
    }

    // Plain text: every line of the quote is still quoted, and wrapped
    $expected = "Hello,\n\n"
      . "> When can I edit graduation years? I switched majors to computer\n"
      . "> science after seeing\n"
      . "> the positive impact of Techscore on my community.\n\n"
      . "Thanks!";
    $this->assertEquals($expected, $parts['text/plain; charset=utf8']);

    // HTML: exactly one quote, with the entire text
    $matches = array();
    $html = $parts['text/html; charset=utf8'];
    $this->assertEquals(1, preg_match_all('@<blockquote[^>]*>(.*?)</blockquote>@s', $html, $matches));
    $this->assertEquals(
      "When can I edit graduation years? I switched majors to computer science after seeing "
      . "the positive impact of Techscore on my community.",
      trim(strip_tags($matches[1][0]))
    );
  }
}
