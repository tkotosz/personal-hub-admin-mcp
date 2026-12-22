Feature: List bills
  Rules:
    - Bills are listed a page at a time, 20 unless asked otherwise and at most 50.
    - Only the filters given narrow the list.
    - Each bill says where its document and the bill itself can be seen.

  Scenario: The bills of a property waiting to be passed on
    Given the bills service lists two bills and has more
    When the owner lists the water bills of "flat-a" waiting to be passed on
    Then both bills are listed with their place, their statement and where to see them
    And there is a next page
    And the bills service was asked for 20 water bills of "flat-a" waiting to be passed on

  Scenario: The next page of every bill
    Given the bills service lists its last bill
    When the owner lists 5 bills from the page "page-2"
    Then there is no next page
    And the bills service was asked for 5 bills from the page "page-2", without a filter

  Scenario Outline: A list that is not valid is not asked for
    When the owner lists bills with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem                     |
      | a state nobody knows        |
      | a type nobody knows         |
      | a day that does not exist   |
      | a yes that is a word        |
      | a page of 0                 |
      | a page of 51                |
      | an empty page to start from |

  Scenario: The bills service is down
    Given the bills service is down
    When the owner lists 5 bills from the page "page-2"
    Then it is refused as "unavailable"
