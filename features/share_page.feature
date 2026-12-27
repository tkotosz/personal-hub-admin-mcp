Feature: Share page
  Rules:
    - The page is public: the receipt says so, and that it was sent to nobody.
    - A new link never gets an end nobody chose: the days are given, or null for never.
    - A new version goes behind the page's own link: its address and its end stay.
    - A link that downloads its file never becomes a page.

  Scenario: A page behind a new link
    Given the shares service publishes pages
    When the owner's agent shares the page "file-1" for 30 days
    Then the page's link is shown with when it ends
    And the receipt says "anyone with the link sees it"
    And the page was asked for with 30 days

  Scenario: A page that never ends, because the owner said so
    Given the shares service publishes pages that never end
    When the owner's agent shares the page "file-1" for good
    Then the page's link is shown without an end
    And the page was asked for without an end

  Scenario: Nobody said how long
    When the owner's agent shares the page "file-1" without saying how long
    Then it is refused as "invalid_input", saying "agree with the owner"
    And the shares service is asked nothing

  Scenario Outline: What can't be asked for
    When the owner's agent shares the page "<file>" for <days> days
    Then it is refused as "invalid_input", saying "<field>"
    And the shares service is asked nothing

    Examples:
      | file   | days | field         |
      |        | 30   | fileId        |
      | file-1 | 0    | expiresInDays |
      | file-1 | 3651 | expiresInDays |

  Scenario Outline: The longest and the shortest
    Given the shares service publishes pages
    When the owner's agent shares the page "file-1" for <days> days
    Then the page's link is shown with when it ends

    Examples:
      | days |
      | 1    |
      | 3650 |

  Scenario Outline: A new version behind the page's link
    Given the shares service has a page link and a download link
    When the owner's agent puts "file-2" behind "<link>"
    Then the page's link is shown with when it ends
    And the receipt says "the new version"
    And only the page's link got "file-2"

    Examples:
      | link                          |
      | https://share.example.test/pg |
      | share-page                    |

  Scenario: The link is among many
    Given the shares service has the page link on its second page of links
    When the owner's agent puts "file-2" behind "https://share.example.test/pg"
    Then the page's link is shown with when it ends
    And both pages of links were looked at

  Scenario: The link there downloads its file
    Given the shares service has a page link and a download link
    When the owner's agent puts "file-2" behind "https://share.example.test/dl"
    Then it is refused as "conflict", saying "downloads its file"
    And no link was changed

  Scenario: No such link, or it ended
    Given the shares service has a page link and a download link
    When the owner's agent puts "file-2" behind "https://share.example.test/gone"
    Then it is refused as "not_found", saying "/shares"
    And no link was changed

  Scenario: A new version with an end of its own
    When the owner's agent puts "file-2" behind "https://share.example.test/pg" for 7 days
    Then it is refused as "invalid_input", saying "keeps its end"
    And the shares service is asked nothing

  Scenario Outline: The shares service refuses the page
    Given the page is refused with "<code>"
    When the owner's agent shares the page "file-1" for 30 days
    Then it is refused as "<kind>", saying "<hint>"

    Examples:
      | code              | kind          | hint            |
      | NOT_HTML          | invalid_input | text/html       |
      | NOT_FOUND         | not_found     | search          |
      | FILES_UNAVAILABLE | unavailable   | Try again       |

  Scenario Outline: It is not known whether the page is public
    Given the page answer <problem>
    When the owner's agent shares the page "file-1" for 30 days
    Then it is refused as "uncertain", saying "Look at the links in Admin"

    Examples:
      | problem           |
      | does not come     |
      | has no id         |
      | has no address    |
      | has no name       |
      | is no page        |

  Scenario: The links can't be looked up
    Given the shares service can't be reached
    When the owner's agent puts "file-2" behind "https://share.example.test/pg"
    Then it is refused as "unavailable"
    And no link was changed
