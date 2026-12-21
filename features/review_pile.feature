Feature: Review pile
  Rules:
    - The held proposals are listed oldest first, a page at a time.
    - Each shows what is needed to answer it: its sender, its reasons and its choices.
    - A page is at most 50 proposals, and long texts are cut.

  Scenario: Read the first page
    Given the review pile holds two mails
    When I read the review pile
    Then I see both mails with their choices and that there is a next page

  Scenario: Read one service's pile
    Given the review pile holds two mails
    When I read the review pile of the service "gmail" asking for 5
    Then Brain was asked for 5 proposals of "gmail"

  Scenario: Long texts are cut
    Given the review pile holds a mail with a very long subject
    When I read the review pile
    Then the subject is cut to 300 characters

  Scenario Outline: A request that is not valid is not sent
    When I read the review pile with "<problem>"
    Then the pile is refused as "invalid_input"
    And Brain received no request for the pile

    Examples:
      | problem                    |
      | 0 proposals                |
      | 51 proposals               |
      | a service with capitals    |
      | an empty cursor            |

  Scenario: A pile without its page is unavailable
    Given Brain gives a pile without its page
    When I read the review pile
    Then the pile is refused as "unavailable"

  Scenario: The pile is unavailable
    Given Brain gives no answer for the pile
    When I read the review pile
    Then the pile is refused as "unavailable"
