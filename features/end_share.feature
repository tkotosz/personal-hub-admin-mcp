Feature: End share
  Rules:
    - A link ends at once and for good; its file stays.
    - The owner names a link by its address, a page's or a file's.

  Scenario Outline: A link is ended
    Given the shares service has a page link and a download link
    When the owner's agent ends the link "<link>"
    Then the ended link is shown as "<address>"
    And the receipt says "for good"
    And only "<id>" was ended

    Examples:
      | link                          | address                       | id             |
      | https://share.example.test/pg | https://share.example.test/pg | share-page     |
      | share-download                | https://share.example.test/dl | share-download |

  Scenario: No such link, or it ended before
    Given the shares service has a page link and a download link
    When the owner's agent ends the link "https://share.example.test/gone"
    Then it is refused as "not_found", saying "/shares"
    And no link was changed

  Scenario: No link named
    When the owner's agent ends the link " "
    Then it is refused as "invalid_input", saying "link"
    And the shares service is asked nothing

  Scenario Outline: It is not known whether the link ended
    Given the shares service has a page link and a download link
    And the end <problem>
    When the owner's agent ends the link "https://share.example.test/pg"
    Then it is refused as "uncertain", saying "Look at the links in Admin"

    Examples:
      | problem                 |
      | does not come           |
      | comes without its day   |
      | comes without the link  |

  Scenario: The links can't be looked up
    Given the shares service can't be reached
    When the owner's agent ends the link "https://share.example.test/pg"
    Then it is refused as "unavailable"
    And no link was changed
