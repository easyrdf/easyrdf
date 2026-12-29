<?php
namespace EasyRdf\Serialiser;

/**
 * EasyRdf
 *
 * LICENSE
 *
 * Copyright (c) Nicholas J Humfrey.  All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are met:
 * 1. Redistributions of source code must retain the above copyright
 *    notice, this list of conditions and the following disclaimer.
 * 2. Redistributions in binary form must reproduce the above copyright notice,
 *    this list of conditions and the following disclaimer in the documentation
 *    and/or other materials provided with the distribution.
 * 3. The name of the author 'Nicholas J Humfrey" may be used to endorse or
 *    promote products derived from this software without specific prior
 *    written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS"
 * AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE
 * IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE
 * ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE
 * LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR
 * CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF
 * SUBSTITUTE GOODS OR SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS
 * INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN
 * CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE)
 * ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE
 * POSSIBILITY OF SUCH DAMAGE.
 *
 * @package    EasyRdf
 * @copyright  Copyright (c) Nicholas J Humfrey
 * @license    https://www.opensource.org/licenses/bsd-license.php
 */

use EasyRdf\Graph;
use EasyRdf\Literal;
use EasyRdf\RdfNamespace;
use EasyRdf\TestCase;

require_once dirname(dirname(dirname(__FILE__))).
             DIRECTORY_SEPARATOR.'TestHelper.php';

class TurtleTest extends TestCase
{
    /** @var Turtle */
    protected $serialiser = null;
    /** @var Graph */
    protected $graph = null;

    public function setUp(): void
    {
        $this->graph = new Graph();
        $this->serialiser = new Turtle();
    }

    public function tearDown(): void
    {
        RdfNamespace::reset();
        RdfNamespace::resetNamespaces();
    }

    public function testEscapeIri()
    {
        $this->assertSame(
            '<http://example.com/>',
            Turtle::escapeIri('http://example.com/')
        );
    }

    public function testEscapeIriAngleBracket()
    {
        $this->assertSame(
            '<http://google.com/search?q=<\>>',
            Turtle::escapeIri('http://google.com/search?q=<>')
        );
    }

    public function testQuotedString()
    {
        $this->assertSame(
            '"The man said \\"Hello\\""',
            Turtle::quotedString('The man said "Hello"')
        );
    }

    public function testMultilineQuotedString()
    {
        $this->assertSame(
            '"""Hello	World"""',
            Turtle::quotedString('Hello	World')
        );
    }

    public function testSerialiseResource()
    {
        $res = $this->graph->resource('http://example.com/');
        $this->assertSame(
            '<http://example.com/>',
            $this->serialiser->serialiseResource($res)
        );
    }

    public function testSerialiseResourceShortenable()
    {
        $res = $this->graph->resource('http://xmlns.com/foaf/0.1/name');
        $this->assertSame(
            'foaf:name',
            $this->serialiser->serialiseResource($res)
        );
    }

    public function testSerialiseResourceBnode()
    {
        $res = $this->graph->newBnode();
        $this->assertSame(
            '_:genid1',
            $this->serialiser->serialiseResource($res)
        );
    }

    public function testSerialiseResourceAngleBracket()
    {
        $res = $this->graph->resource('http://google.com/search?q=<>');
        $this->assertSame(
            '<http://google.com/search?q=<\>>',
            $this->serialiser->serialiseResource($res)
        );
    }

    public function testSerialiseLiteral()
    {
        $literal = new Literal('Hello World');
        $this->assertSame(
            '"Hello World"',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralMultiline()
    {
        $literal = new Literal("Hello\nWorld");
        $this->assertSame(
            "\"\"\"Hello\nWorld\"\"\"",
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralInteger()
    {
        $literal = new Literal\Integer(1);
        $this->assertSame(
            '1',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralInteger2()
    {
        $this->graph->addLiteral('http://example.com/', 'schema:version', 72358096);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix schema: <http://schema.org/> .\n\n".
            "<http://example.com/> schema:version 72358096 .\n",
            $turtle
        );
    }

    public function testSerialiseLiteralDecimal()
    {
        $literal = new Literal\Decimal(1.01);
        $this->assertSame(
            '1.01',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralDouble()
    {
        $literal = Literal::create(1, null, 'xsd:double');
        $this->assertSame(
            '1.000000e+0',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralBoolean()
    {
        $literal = Literal::create(true);
        $this->assertSame(
            'true',
            $this->serialiser->serialiseLiteral($literal)
        );

        $literal = Literal::create(false);
        $this->assertSame(
            'false',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralOtherXsd()
    {
        $literal = Literal::create('value', null, 'xsd:other');
        $this->assertSame(
            '"value"^^xsd:other',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralOtherDatatype()
    {
        $literal = Literal::create('value', null, 'http://example.com/dt');
        $this->assertSame(
            '"value"^^ns0:dt',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseLiteralWithLang()
    {
        $literal = Literal::create('valeur', 'fr');
        $this->assertSame(
            '"valeur"@fr',
            $this->serialiser->serialiseLiteral($literal)
        );
    }

    public function testSerialiseObjectLiteral()
    {
        $literal = new Literal('Hello World');
        $this->assertSame(
            '"Hello World"',
            $this->serialiser->serialiseObject($literal)
        );
    }

    public function testSerialiseObjectResource()
    {
        $res = $this->graph->resource('http://example.com/');
        $this->assertSame(
            '<http://example.com/>',
            $this->serialiser->serialiseObject($res)
        );
    }

    public function testSerialiseObjectUnknown()
    {
        $this->setExpectedException(
            'InvalidArgumentException',
            'serialiseObject() requires $object to be of type EasyRdf\Resource or EasyRdf\Literal'
        );
        $this->serialiser->serialiseObject($this);
    }

    public function testSerialise()
    {
        $joe = $this->graph->resource(
            'http://example.com/joe#me',
            'foaf:Person'
        );
        $joe->set('foaf:name', 'Joe Bloggs');
        $joe->set(
            'foaf:homepage',
            $this->graph->resource('http://example.com/joe/')
        );

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "\n".
            "<http://example.com/joe#me>\n".
            "  a foaf:Person ;\n".
            "  foaf:name \"Joe Bloggs\" ;\n".
            "  foaf:homepage <http://example.com/joe/> .\n\n",
            $turtle
        );
    }

    public function testSerialiseMultipleValues()
    {
        $joe = $this->graph->resource(
            'http://example.com/joe#me',
            'foaf:Person'
        );
        $joe->add('foaf:name', 'Joseph');
        $joe->add('foaf:name', 'Joe');
        $joe->add('foaf:name', 'Josh');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "\n".
            "<http://example.com/joe#me>\n".
            "  a foaf:Person ;\n".
            "  foaf:name \"Joseph\", \"Joe\", \"Josh\" .\n\n",
            $turtle
        );
    }

    public function testSerialiseAnonymousSubject()
    {
        $this->graph->resource('http://example.com/joe#me');
        $anon =  $this->graph->newBnode();
        $anon->addLiteral('foaf:name', 'Anon');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "\n".
            "[] foaf:name \"Anon\" .\n",
            $turtle
        );
    }

    public function testSerialiseBnode()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $alice = $this->graph->resource('http://example.com/alice#me');
        $project =  $this->graph->newBnode();
        $project->add('foaf:name', 'Amazing Project');
        $joe->add('foaf:currentProject', $project);
        $alice->add('foaf:currentProject', $project);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:currentProject _:genid1 .\n".
            "<http://example.com/alice#me> foaf:currentProject _:genid1 .\n".
            "_:genid1 foaf:name \"Amazing Project\" .\n",
            $turtle
        );
    }

    public function testSerialiseNestedBnode1()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $amy =  $this->graph->newBnode();
        $amy->addLiteral('foaf:name', 'Amy');
        $joe->add('foaf:knows', $amy);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "\n".
            "<http://example.com/joe#me> foaf:knows [ foaf:name \"Amy\" ] .\n",
            $turtle
        );
    }

    public function testSerialiseNestedBnode2()
    {
        $doc = $this->graph->resource('http://example.com/doc');
        $joe = $this->graph->newBnode();
        $doc->set('dc:creator', $joe);
        $joe->set('foaf:name', 'Joe');
        $joe->addResource('foaf:homepage', 'http://example.com/joe');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix dc: <http://purl.org/dc/terms/> .\n".
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/doc> dc:creator [\n".
            "    foaf:name \"Joe\" ;\n".
            "    foaf:homepage <http://example.com/joe>\n".
            "  ] .\n",
            $turtle
        );
    }

    public function testSerialiseNestedBnode3()
    {
        $alice = $this->graph->newBnode();
        $alice->add('foaf:name', 'Alice');
        $bob = $this->graph->newBnode();
        $bob->add('foaf:name', 'Bob');
        $bob->addResource('foaf:mbox', 'mailto:bob@example.com');
        $eve = $this->graph->newBnode();
        $eve->add('foaf:name', 'Eve');
        $alice->add('foaf:knows', $bob);
        $bob->add('foaf:knows', $eve);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "[]\n".
            "  foaf:name \"Alice\" ;\n".
            "  foaf:knows [\n".
            "    foaf:name \"Bob\" ;\n".
            "    foaf:mbox <mailto:bob@example.com> ;\n".
            "    foaf:knows [ foaf:name \"Eve\" ]\n".
            "  ] .\n\n",
            $turtle
        );
    }

    public function testSerialiseNestedBnode4()
    {
        $joe =  $this->graph->newBnode();
        $alice =  $this->graph->newBnode();
        $joe->add('foaf:name', 'Joe');
        $alice->add('foaf:name', 'Alice');
        $joe->add('foaf:knows', $alice);
        $alice->add('foaf:knows', $joe);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "_:genid1\n".
            "  foaf:name \"Joe\" ;\n".
            "  foaf:knows [\n".
            "    foaf:name \"Alice\" ;\n".
            "    foaf:knows _:genid1\n".
            "  ] .\n\n",
            $turtle
        );
    }

    public function testSerialiseCollection()
    {
        $joe =  $this->graph->resource('http://example.com/joe');
        $pets =  $this->graph->newBnode('rdf:List');
        $pets->append('Rat');
        $pets->append('Cat');
        $pets->append('Goat');
        $joe->add('foaf:pets', $pets);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe> foaf:pets (\n".
            "   \"Rat\"\n".
            "   \"Cat\"\n".
            "   \"Goat\"\n".
            " ) .\n",
            $turtle
        );
    }

    public function testSerialiseCollectionSingle()
    {
        $joe =  $this->graph->resource('http://example.com/joe');
        $pets =  $this->graph->newBnode('rdf:List');
        $pets->append('Rat');
        $joe->add('foaf:pets', $pets);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe> foaf:pets ( \"Rat\" ) .\n",
            $turtle
        );
    }

    public function testSerialiseCollectionEmpty()
    {
        $joe =  $this->graph->resource('http://example.com/joe');
        $pets =  $this->graph->newBnode('rdf:List');
        $joe->add('foaf:pets', $pets);

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe> foaf:pets ( ) .\n",
            $turtle
        );
    }

    private function roundTrip(Graph $graph)
    {
        $parsed = new Graph();
        $parsed->parse($this->serialiser->serialise($graph, 'turtle'), 'turtle');
        return $parsed;
    }

    public function testSerialiseCollectionWithBlankNodeItemsInAnyOrder()
    {
        foreach (array('_:owner', '_:head', '_:tail') as $firstSubject) {
            $graph = new Graph();
            $graph->addResource('_:owner', 'owl:withRestrictions', '_:head');
            $graph->addResource('_:head', 'rdf:first', '_:min');
            $graph->addResource('_:head', 'rdf:rest', '_:tail');
            $graph->addResource('_:tail', 'rdf:first', '_:max');
            $graph->addResource('_:tail', 'rdf:rest', 'rdf:nil');
            $graph->addLiteral('_:min', 'xsd:minLength', '3');
            $graph->addLiteral('_:max', 'xsd:maxLength', '8');

            // Materialise this subject first to vary the order returned by Graph::resources().
            $graph->resource($firstSubject);
            $parsed = $this->roundTrip($graph);
            $this->assertSame($graph->countTriples(), $parsed->countTriples(), $firstSubject);
            $owner = $parsed->resourcesMatching('owl:withRestrictions')[0];
            $head = $owner->get('owl:withRestrictions');
            $this->assertStringEquals('3', $head->get('rdf:first')->get('xsd:minLength'));
            $this->assertStringEquals('8', $head->get('rdf:rest')->get('rdf:first')->get('xsd:maxLength'));
        }
    }

    public function testSerialiseSharedCollection()
    {
        $pets = $this->graph->newBNode('rdf:List');
        $pets->append('Cat');
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', $pets);
        $this->graph->addResource('http://example.com/amy', 'foaf:pets', $pets);

        $parsed = $this->roundTrip($this->graph);
        $head = $parsed->get('http://example.com/joe', 'foaf:pets');
        $this->assertSame($head, $parsed->get('http://example.com/amy', 'foaf:pets'));
        $this->assertTrue($head->isA('rdf:List'));
        $this->assertStringEquals('Cat', $head->get('rdf:first'));
    }

    public function testSerialiseCollectionWithSharedTail()
    {
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', '_:head');
        $this->graph->addResource('http://example.com/amy', 'foaf:pets', '_:tail');
        $this->graph->addLiteral('_:head', 'rdf:first', 'Cat');
        $this->graph->addResource('_:head', 'rdf:rest', '_:tail');
        $this->graph->addLiteral('_:tail', 'rdf:first', 'Dog');
        $this->graph->addResource('_:tail', 'rdf:rest', 'rdf:nil');

        $parsed = $this->roundTrip($this->graph);
        $head = $parsed->get('http://example.com/joe', 'foaf:pets');
        $tail = $parsed->get('http://example.com/amy', 'foaf:pets');
        $this->assertSame($tail, $head->get('rdf:rest'));
        $this->assertStringEquals('Cat', $head->get('rdf:first'));
        $this->assertStringEquals('Dog', $tail->get('rdf:first'));
    }

    public function testSerialiseNamedCollection()
    {
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', 'http://example.com/list');
        $this->graph->addLiteral('http://example.com/list', 'rdf:first', 'Cat');
        $this->graph->addResource('http://example.com/list', 'rdf:rest', 'rdf:nil');

        $parsed = $this->roundTrip($this->graph);
        $head = $parsed->get('http://example.com/joe', 'foaf:pets');
        $this->assertSame('http://example.com/list', $head->getUri());
        $this->assertStringEquals('Cat', $head->get('rdf:first'));
    }

    public function testSerialiseCollectionWithAnnotatedTail()
    {
        $pets = $this->graph->newBNode('rdf:List');
        $pets->append('Cat');
        $pets->append('Dog');
        $pets->get('rdf:rest')->addLiteral('rdfs:label', 'Last pet');
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', $pets);

        $parsed = $this->roundTrip($this->graph);
        $tail = $parsed->get('http://example.com/joe', 'foaf:pets')->get('rdf:rest');
        $this->assertStringEquals('Last pet', $tail->get('rdfs:label'));
        $this->assertStringEquals('Dog', $tail->get('rdf:first'));
    }

    public function testSerialiseNestedCollectionsInExpandedList()
    {
        $this->graph->addLiteral('http://example.com/list', 'rdf:first', 'Cat');
        $this->graph->addResource('http://example.com/list', 'rdf:rest', '_:tail');
        $this->graph->addResource('_:tail', 'rdf:first', '_:empty');
        $this->graph->addResource('_:tail', 'rdf:rest', '_:last');
        $this->graph->addResource('_:last', 'rdf:first', '_:nested');
        $this->graph->addResource('_:last', 'rdf:rest', 'rdf:nil');
        $this->graph->addResource('_:empty', 'rdf:type', 'rdf:List');
        $this->graph->addResource('_:nested', 'rdf:type', 'rdf:List');
        $this->graph->addLiteral('_:nested', 'rdf:first', 'Dog');
        $this->graph->addResource('_:nested', 'rdf:rest', 'rdf:nil');

        $parsed = $this->roundTrip($this->graph);
        $tail = $parsed->get('http://example.com/list', 'rdf:rest');
        $empty = $tail->get('rdf:first');
        $nested = $tail->get('rdf:rest/rdf:first');
        $this->assertTrue($empty->isBNode());
        $this->assertTrue($empty->isA('rdf:List'));
        $this->assertFalse($empty->hasProperty('rdf:first'));
        $this->assertTrue($nested->isBNode());
        $this->assertTrue($nested->isA('rdf:List'));
        $this->assertStringEquals('Dog', $nested->get('rdf:first'));
        $this->assertSame($parsed->resource('rdf:nil'), $nested->get('rdf:rest'));
    }

    public function testSerialiseCollectionWithMultipleFirstValues()
    {
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', '_:head');
        $this->graph->addLiteral('_:head', 'rdf:first', array('Cat', 'Dog'));
        $this->graph->addResource('_:head', 'rdf:rest', 'rdf:nil');

        $parsed = $this->roundTrip($this->graph);
        $head = $parsed->get('http://example.com/joe', 'foaf:pets');
        $this->assertTrue($head->hasProperty('rdf:first', 'Cat'));
        $this->assertTrue($head->hasProperty('rdf:first', 'Dog'));
    }

    public function testSerialiseCollectionWithMultipleRestValues()
    {
        $this->graph->addResource('http://example.com/joe', 'foaf:pets', '_:head');
        $this->graph->addLiteral('_:head', 'rdf:first', 'Cat');
        $this->graph->addResource('_:head', 'rdf:rest', 'rdf:nil');
        $this->graph->addResource('_:head', 'rdf:rest', '_:tail');
        $this->graph->addLiteral('_:tail', 'rdf:first', 'Dog');
        $this->graph->addResource('_:tail', 'rdf:rest', 'rdf:nil');

        $parsed = $this->roundTrip($this->graph);
        $head = $parsed->get('http://example.com/joe', 'foaf:pets');
        $this->assertCount(2, $head->allResources('rdf:rest'));
        $this->assertStringEquals('Dog', $head->all('rdf:rest/rdf:first')[0]);
    }

    public function testSerialiseLang()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', new Literal('Joe', 'en'));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"Joe\"@en .\n",
            $turtle
        );
    }

    public function testSerialiseEscaped()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', '\n');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"\\\\n\" .\n",
            $turtle
        );
    }

    public function testSerialiseEscaped2()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', '"Joe"');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"\\\"Joe\\\"\" .\n",
            $turtle
        );
    }

    public function testSerialiseMultiLineEscaped()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', "Line 1\nLine 2");

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"\"\"Line 1\nLine 2\"\"\" .\n",
            $turtle
        );
    }

    public function testSerialiseMultiLineEscaped2()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', "\t".'"""'."\t");

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"\"\"\t\\\"\"\"\t\"\"\" .\n",
            $turtle
        );
    }

    public function testSerialiseMultiLineEscaped3()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:name', "\t".'""Doe"');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:name \"\"\"\t\"\"Doe\\\"\"\"\" .\n",
            $turtle
        );
    }

    public function testSerialiseBooleanDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:truth', Literal::create(true));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:truth true .\n",
            $turtle
        );
    }

    public function testSerialiseDecimalDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:age', new Literal\Decimal(1.5));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:age 1.5 .\n",
            $turtle
        );
    }

    public function testSerialiseDoubleDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:age', Literal::create(1.5, null, 'xsd:double'));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:age 1.500000e+0 .\n",
            $turtle
        );
    }

    public function testSerialiseIntegerDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:age', new Literal\Integer(49));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:age 49 .\n",
            $turtle
        );
    }

    public function testSerialiseDateTimeDatatype()
    {
        $doc = $this->graph->resource('http://example.com/');
        $doc->set('dc:date', new Literal\DateTime('2012-11-04T13:01:26+01:00'));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix dc: <http://purl.org/dc/terms/> .\n".
            "@prefix xsd: <http://www.w3.org/2001/XMLSchema#> .\n\n".
            "<http://example.com/> dc:date \"2012-11-04T13:01:26+01:00\"^^xsd:dateTime .\n",
            $turtle
        );
    }

    public function testSerialiseOtherDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set('foaf:foo', Literal::create('foobar', null, 'xsd:other'));

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "@prefix xsd: <http://www.w3.org/2001/XMLSchema#> .\n\n".
            "<http://example.com/joe#me> foaf:foo \"foobar\"^^xsd:other .\n",
            $turtle
        );
    }

    public function testSerialiseUnknownDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set(
            'foaf:foo',
            Literal::create('foobar', null, 'http://example.com/ns/type')
        );

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "@prefix ns0: <http://example.com/ns/> .\n\n".
            "<http://example.com/joe#me> foaf:foo \"foobar\"^^ns0:type .\n",
            $turtle
        );
    }

    public function testSerialiseShortenableResource()
    {
        RdfNamespace::set("example", 'http://example.com/');
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->add('rdf:type', 'foaf:Person');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix example: <http://example.com/> .\n\n".
            "example:joe#me a \"foaf:Person\" .\n",
            $turtle
        );
    }

    public function testSerialiseUnshortenableDatatype()
    {
        $joe = $this->graph->resource('http://example.com/joe#me');
        $joe->set(
            'foaf:foo',
            Literal::create('foobar', null, 'http://example.com/datatype/')
        );

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n\n".
            "<http://example.com/joe#me> foaf:foo \"foobar\"^^<http://example.com/datatype/> .\n",
            $turtle
        );
    }

    public function testSerialisePropertyWithUnknownNamespace()
    {
        $joe = $this->graph->resource('http://www.example.com/joe#me');
        $joe->set('http://example.com/ns/prop', 'bar');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertStringContainsString(
            "@prefix ns0: <http://example.com/ns/> .",
            $turtle
        );
        $this->assertSame(
            "@prefix ns0: <http://example.com/ns/> .\n\n".
            "<http://www.example.com/joe#me> ns0:prop \"bar\" .\n",
            $turtle
        );
    }

    public function testSerialiseUnshortenableProperty()
    {
        $joe = $this->graph->resource('http://www.example.com/joe#me');
        $joe->set('http://example.com/property/', 'bar');

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');
        $this->assertSame(
            "<http://www.example.com/joe#me> <http://example.com/property/> \"bar\" .\n",
            $turtle
        );
    }

    public function testSerialiseEmptyPrefix()
    {
        RdfNamespace::set('', 'http://foo/bar/');

        $joe = $this->graph->resource(
            'http://foo/bar/me',
            'foaf:Person'
        );

        $joe->set('foaf:name', 'Joe Bloggs');
        $joe->set(
            'foaf:homepage',
            $this->graph->resource('http://example.com/joe/')
        );

        $turtle = $this->serialiser->serialise($this->graph, 'turtle');

        $this->assertSame(
            "@prefix : <http://foo/bar/> .\n".
            "@prefix foaf: <http://xmlns.com/foaf/0.1/> .\n".
            "\n".
            ":me\n".
            "  a foaf:Person ;\n".
            "  foaf:name \"Joe Bloggs\" ;\n".
            "  foaf:homepage <http://example.com/joe/> .\n\n",
            $turtle
        );
    }

    public function testSerialiseUnsupportedFormat()
    {
        $this->setExpectedException(
            'EasyRdf\Exception',
            'EasyRdf\Serialiser\Turtle does not support: unsupportedformat'
        );
        $this->serialiser->serialise(
            $this->graph,
            'unsupportedformat'
        );
    }

    /**
     * @see https://github.com/easyrdf/easyrdf/issues/115
     */
    public function testIssue115()
    {
        $triples = <<<RDF
<http://example.com/id/1> <http://www.w3.org/2000/01/rdf-schema#type> <http://example.com/ns/animals/dog> .
<http://example.com/id/2> <http://www.w3.org/2000/01/rdf-schema#type> <http://example.com/ns/animals/cat> .
<http://example.com/id/3> <http://www.w3.org/2000/01/rdf-schema#type> <http://example.com/ns/animals/bird> .
<http://example.com/id/4> <http://www.w3.org/2000/01/rdf-schema#type> <http://example.com/ns/animals/reptiles/snake> .
RDF;

        RdfNamespace::set('id', 'http://example.com/id/');
        RdfNamespace::set('animals', 'http://example.com/ns/animals/');

        //  parse graph
        $graph = new Graph();
        $graph->parse($triples, 'ntriples');

        //  dump as text/turtle
        $turtle = $graph->serialise('turtle');

        $this->assertEquals(readFixture('turtle/gh115-nested-namespaces.ttl'), $turtle);
    }
}
