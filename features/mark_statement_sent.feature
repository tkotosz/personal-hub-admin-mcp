Feature: Mark statement sent
  Rules:
    - The total is the one the owner approved: when the statement comes to another one, it stays a draft.
    - The message is kept as the owner sends it.
    - Marking it sent makes no link and sends nothing.

  Scenario: The owner approved it
    Given the bills service marks statements sent
    When the owner approves "statement-1" with the total 104175 and the message "Hello"
    Then the statement is shown as "SENT" with the total 104175
    And the receipt says "made no link and sent nothing"
    And the bills service was given the total 104175 and the message "Hello" for "statement-1"

  Scenario: The total changed since
    Given the bills service refuses to "mark the statement sent" with "TOTAL_CHANGED"
    When the owner approves "statement-1" with the total 104175 and the message "Hello"
    Then it is refused as "conflict", saying "show the owner the new total"

  Scenario Outline: An approval that is not complete
    When the owner approves "statement-1" with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem              |
      | no total             |
      | a total in words     |
      | no message           |
      | an empty message     |

  Scenario: The statement comes back as a draft
    Given the bills service leaves the statement a draft
    When the owner approves "statement-1" with the total 104175 and the message "Hello"
    Then it is refused as "uncertain"

  Scenario: It is not known whether it was marked
    Given the bills service does not confirm to "mark the statement sent"
    When the owner approves "statement-1" with the total 104175 and the message "Hello"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
