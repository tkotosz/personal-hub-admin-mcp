Feature: Revise statement
  Rules:
    - What is given replaces that part of the draft; what is left out is kept.
    - An empty message, or no lines, removes them.
    - Only a draft can be revised, and nothing is sent.

  Scenario: The message is written
    Given the bills service changes drafts
    When the owner changes the message of "statement-1" to "Hello"
    Then the changed draft is shown
    And the receipt says "Nothing was sent"
    And the bills service was given only the message "Hello" for "statement-1"

  Scenario: The message and the lines are removed
    Given the bills service changes drafts
    When the owner removes the message and the lines of "statement-1"
    Then the bills service was given an empty message and no lines for "statement-1"

  Scenario Outline: A change that is not valid is not sent
    When the owner revises "statement-1" with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem                 |
      | nothing                 |
      | no bills                |
      | a line without a label  |

  Scenario: The statement was sent already
    Given the bills service refuses to "change the draft" with "NOT_DRAFT"
    When the owner changes the message of "statement-1" to "Hello"
    Then it is refused as "conflict", saying "tell the owner its status"

  Scenario: It is not known whether the draft was changed
    Given the bills service does not confirm to "change the draft"
    When the owner changes the message of "statement-1" to "Hello"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
