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

  public function testMailWrapsPlainText() {
    // 11 words are 65 characters long, and 12 words are 71
    $expectations = array(
      // no quotes: same as wordwrap
      $this->words(20) => $this->words(12) . "\n" . $this->words(8),
      // short quotes are left alone
      "> one\n> two" => "> one\n> two",
      // long quotes are continued with the same prefix
      "> " . $this->words(20) => "> " . $this->words(11) . "\n> " . $this->words(9),
      "> > " . $this->words(20) => "> > " . $this->words(11) . "\n> > " . $this->words(9),
      // only leading markers count
      "one > " . $this->words(20) => "one > " . $this->words(11) . "\n" . $this->words(9),
    );
    foreach ($expectations as $body => $expected) {
      $parts = $this->mailParts($body);
      $this->assertEquals($expected, $parts['text/plain; charset=utf8']);
    }
  }

  public function testMailKeepsQuotedBlock() {
    $quote = "> When can I edit graduation years? I switched majors to computer science after seeing\n"
      . "> the positive impact of Techscore on my community.";
    $body = "Hello,\n\n" . $quote . "\n\nThanks!";

    $parts = $this->mailParts($body);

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

  /**
   * Sends message via DB::mail, and returns its parts.
   *
   * @param String $body the body of the message to send
   * @return Array map of MIME type to content
   */
  private function mailParts($body) {
    $this->assertTrue(DB::mail('test@example.com', 'Test', $body));

    $inbox = $this->mailSender->getInbox();
    $email = array_pop($inbox);

    $parts = array();
    foreach ($email->getAlternatives() as $alternative) {
      $parts[$alternative->getMimeType()] = $alternative->getContent();
    }
    return $parts;
  }

  /**
   * Creates text with given number of five-letter words.
   *
   * @param int $count how many words
   * @return String the words, separated by one space
   */
  private function words($count) {
    return implode(' ', array_fill(0, $count, 'words'));
  }
}
