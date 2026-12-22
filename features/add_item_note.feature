Feature: Add item note
  Rules:
    - A note is a plain fact of the thing itself, or a web page about it with the page's title: one of the two.
    - Adding it again makes a second one.

  Scenario: A repair is noted
    Given the inventory adds notes and pages
    When the owner notes on "item-1" that "The zip was replaced under warranty."
    Then the entry "entry-1" is shown on the item, with where to see it
    And the inventory was given the note "The zip was replaced under warranty." for "item-1"

  Scenario: The page of its manual
    Given the inventory adds notes and pages
    When the owner adds the page "https://outdoor.example/ridge-2" titled "Ridge 2 manual" to "item-1"
    Then the entry "entry-2" is shown on the item, with where to see it
    And the inventory was given the page "https://outdoor.example/ridge-2" titled "Ridge 2 manual" for "item-1"

  Scenario Outline: What is neither a note nor a page is not sent
    When the owner adds to "item-1" <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the inventory is asked nothing

    Examples:
      | problem                 | reason                              |
      | nothing                 | Give either text                    |
      | a note and a page       | Give either text                    |
      | a note with a title     | Give either text                    |
      | a page without title    | Give either text                    |
      | a title without page    | Give either text                    |
      | a page that is none     | address                             |
      | a note of only spaces   | text must be                        |

  Scenario: The item is not there
    Given the inventory refuses to "add the note" with "NOT_FOUND"
    When the owner notes on "item-9" that "The zip was replaced under warranty."
    Then it is refused as "not_found"

  Scenario: It is not known whether the page was saved
    Given the inventory does not confirm to "add the page"
    When the owner adds the page "https://outdoor.example/ridge-2" titled "Ridge 2 manual" to "item-1"
    Then it is refused as "uncertain", saying "get_item"
    And the inventory was asked once
