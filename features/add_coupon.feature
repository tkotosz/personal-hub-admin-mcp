Feature: Add coupon
  In order to use a store's coupon before it ends
  As the owner
  I want Claude to keep it from a photo and remind me on the days it helps

  Rules:
    - A coupon is kept with what it gives, its valid days and its barcode, linked with its store; the store is found by its name, or made. The rest of what it says is a note.
    - It has one reminder, which alerts at 09:00 on the first valid day, every Saturday, two days before the last day and on the last day, each day once. Done answers one alert only.
    - Until a till has taken the barcode from the phone, the alerts say to take the paper.
    - The same coupon (the same barcode, or without one the same title, valid at the same time) is not kept twice: adding it again does only what is missing.
    - A coupon that is over, was used, or is known with other days is refused, and so is a barcode number that does not check.
    - The first refusal stops the rest, and says what was done before it.

  Background:
    Given today is "2026-01-07"
    And Brain has the store "Example store"

  Scenario: A new coupon
    When I add the coupon "500 Ft off from 5000 Ft" of "Example store" valid from "2026-01-08" to "2026-01-20" with everything it says
    Then the coupon "Example store: 500 Ft off from 5000 Ft" is kept for "2026-01-08T00:00:00+01:00" to "2026-01-20T23:59:59+01:00" with its barcode
    And it is linked with "Example store"
    And its conditions are noted
    And it has one reminder on "2026-01-20" that closes by itself and opens the coupon
    And the coupon receipt says it is new, with 3 steps

  Scenario Outline: The days it alerts
    When I add the coupon "500 Ft off" of "Example store" valid from "<from>" to "<to>"
    Then the reminder alerts on "<days>"

    Examples:
      | from       | to         | days                                                   |
      | 2026-01-08 | 2026-01-20 | 2026-01-08, 2026-01-10, 2026-01-17, 2026-01-18, 2026-01-20 |
      | 2026-01-10 | 2026-01-12 | 2026-01-10, 2026-01-12                                 |
      | 2026-01-08 | 2026-01-09 | 2026-01-08, 2026-01-09                                 |
      | 2026-01-08 | 2026-01-08 | 2026-01-08                                             |
      | 2025-12-30 | 2026-01-08 | 2025-12-30, 2026-01-03, 2026-01-06, 2026-01-08         |
      | 2026-03-27 | 2026-03-31 | 2026-03-27, 2026-03-28, 2026-03-29, 2026-03-31         |

  Scenario: A coupon valid for years alerts 50 times at most
    When I add the coupon "500 Ft off" of "Example store" valid from "2026-01-08" to "2028-01-08"
    Then the reminder alerts 50 times, the first on "2027-02-06"

  Scenario: Without a first day it is valid from today
    When I add the coupon "500 Ft off" of "Example store" valid to "2026-01-08"
    Then the reminder alerts on "2026-01-07, 2026-01-08"

  Scenario: A coupon that says little
    When I add the coupon "500 Ft off" of "Example store" valid to "2026-01-08"
    Then the coupon is kept without properties
    And nothing is noted

  Scenario: A store Brain does not know
    When I add the coupon "500 Ft off" of "New store" valid to "2026-01-08"
    Then the store "New store" is made
    And it is linked with "New store"

  Scenario: The store is found whatever its capitals
    When I add the coupon "500 Ft off" of "EXAMPLE STORE" valid to "2026-01-08"
    Then no store is made
    And it is linked with "Example store"

  Scenario: Two places of the store's name
    Given Brain has another place called "Example store"
    When I add the coupon "500 Ft off" of "Example store" valid to "2026-01-08"
    Then the coupon is refused as "conflict" because 'Brain has several places called "Example store"'
    And nothing was changed

  Scenario Outline: The alerts say to take the paper until a till has taken the phone
    When I add a coupon where paper only is "<paper only>"
    Then the reminder is called "<title>"

    Examples:
      | paper only | title                                              |
      | not known  | Coupon: Example store: 500 Ft off (take the paper) |
      | true       | Coupon: Example store: 500 Ft off (take the paper) |
      | false      | Coupon: Example store: 500 Ft off                  |

  Scenario: A long title is cut for the reminder
    When I add a coupon that gives a text of 100 letters
    Then the reminder's title is 100 characters and ends with "x… (take the paper)"

  Scenario Outline: The same coupon again does only what is missing
    Given Brain has the coupon already, <state>
    When I add the same coupon again
    Then no coupon is made
    And Brain was asked only to "<asked>"
    And the coupon receipt says it was there already

    Examples:
      | state                          | asked                     |
      | whole                          |                           |
      | without its store              | link                      |
      | without its note               | note                      |
      | without its store and its note | link, note                |

  Scenario: The same coupon without a barcode is known by its title
    Given Brain has the coupon already, without a barcode
    When I add the same coupon again without its barcode
    Then no coupon is made

  Scenario: Another barcode is another coupon
    Given Brain has the coupon already, whole
    When I add the same coupon again with another barcode
    Then a coupon is made

  Scenario: A coupon used before
    Given Brain has the coupon already, used on "2026-01-06"
    When I add the same coupon again
    Then the coupon is refused as "conflict" because "This coupon was used on 2026-01-06"
    And nothing was changed

  Scenario: The same coupon with other days
    Given Brain has the coupon already, valid until another day
    When I add the same coupon again
    Then the coupon is refused as "conflict" because "Brain has this coupon with other days, 2026-01-08 to 2026-01-21"
    And nothing was changed

  Scenario Outline: What was read wrong is refused
    When I add a coupon with <problem>
    Then the coupon is refused as "invalid_input" because "<reason>"
    And nothing was changed

    Examples:
      | problem                          | reason                                                       |
      | no store                         | store must be 1 to 60 characters                             |
      | nothing it gives                 | gives must be 1 to 200 characters                            |
      | no last day                      | validFrom and validTo must be days as YYYY-MM-DD             |
      | a first day that does not exist  | validFrom and validTo must be days as YYYY-MM-DD             |
      | an end before its start          | The coupon would end (2026-01-08) before it starts (2026-01-09) |
      | a last day that is over          | The coupon is over: its last day was 2026-01-06              |
      | a format without a barcode       | barcode must be 1 to 500 characters                          |
      | a barcode without a format       | barcodeFormat must be one of code128, ean13, qr              |
      | a format nobody knows            | barcodeFormat must be one of code128, ean13, qr              |
      | an EAN-13 number that is short   | That is no EAN-13 number                                     |
      | an EAN-13 number read wrong      | That is no EAN-13 number                                     |
      | a negative minimum               | minimumSpend must be a whole number, 0 or more               |
      | a minimum with a fraction        | minimumSpend must be a whole number, 0 or more               |
      | paper only as text               | paperOnly must be true or false                              |
      | empty conditions                 | conditions must be 1 to 2000 characters                      |

  Scenario Outline: A step that fails stops the rest
    Given <step> fails
    When I add the coupon "500 Ft off from 5000 Ft" of "<store>" valid from "2026-01-08" to "2026-01-20" with everything it says
    Then the coupon is refused as "<kind>" because "<reason>"
    And the refusal says that adding it again is safe

    Examples:
      | step                 | store         | kind        | reason                                                                    |
      | making the coupon    | Example store | uncertain   | Stopped at: made the coupon. Nothing was done before it.                  |
      | making the store     | New store     | uncertain   | Done before it: made the coupon (action a-coupon).                        |
      | linking the store    | Example store | uncertain   | Done before it: made the coupon (action a-coupon).                        |
      | noting it            | Example store | uncertain   | Done before it: made the coupon (action a-coupon); linked it with its store |
      | setting the reminder | Example store | uncertain   | Stopped at: set its reminder. Done before it: made the coupon             |
      | a coupon without id  | Example store | uncertain   | The change may already be saved.                                          |

  Scenario Outline: What cannot be read stops it before anything is changed
    Given <read> cannot be read
    When I add the same coupon again
    Then the coupon is refused as "unavailable"
    And nothing was changed

    Examples:
      | read                    |
      | the list of coupons     |
      | the coupons' answer     |
      | a coupon of the list    |
      | the search for the store |
      | the stores' answer      |
      | a store of the answer   |
      | the coupon found        |
      | the coupon's links      |
